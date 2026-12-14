<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Module Traductions : valeurs livrées et modifiées des domaines de l'interface, modifications enregistrées en base
 */

namespace App\Service\Api\Admin\System\Translation;

use App\Entity\Admin\System\TranslationOverride;
use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Translation\TranslationMessageState;
use App\Repository\Admin\System\TranslationOverrideRepository;
use App\Service\Api\AppApiService;
use App\Service\Api\System\TranslationCatalogueService;
use App\Translation\IcuParameterReader;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\MessageCatalogueInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Service\Attribute\Required;

use function Symfony\Component\Translation\t;

class ApiAdminTranslationService extends AppApiService
{
    private TranslationCatalogueService $catalogueService;

    /**
     * Valeurs livrées déjà lues, par domaine puis langue
     * @var array<string, array<string, array<string, string>>>
     */
    private array $shipped = [];

    /**
     * @param TranslationCatalogueService $catalogueService
     * @return void
     */
    #[Required]
    public function setTranslationServices(TranslationCatalogueService $catalogueService): void
    {
        $this->catalogueService = $catalogueService;
    }

    /**
     * Domaines modifiables, ceux servis par l'API
     * @return string[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getDomains(): array
    {
        return $this->catalogueService->getDomains();
    }

    /**
     * Indique si le domaine et la langue existent
     * @param string $domain
     * @param string $locale
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function exists(string $domain, ?string $locale = null): bool
    {
        return $this->catalogueService->hasDomain($domain) &&
            ($locale === null || in_array($locale, $this->getLocales(), true));
    }

    /**
     * Langue de référence, celle des fichiers d'origine : ses clés sont celles du domaine
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getReferenceLocale(): string
    {
        return (string) $this->getParameterBag()->get('kernel.default_locale');
    }

    /**
     * Valeurs livrées d'un domaine dans une langue, lues dans ses fichiers
     * @param string $domain
     * @param string $locale
     * @return array<string, string>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getShippedMessages(string $domain, string $locale): array
    {
        if (isset($this->shipped[$domain][$locale])) {
            return $this->shipped[$domain][$locale];
        }

        $path = (string) $this->getParameterBag()->get('translator.default_path');
        $loader = new YamlFileLoader();
        $messages = [];
        foreach ([$domain . MessageCatalogueInterface::INTL_DOMAIN_SUFFIX, $domain] as $fileDomain) {
            foreach (glob($path . '/' . $fileDomain . '.' . $locale . '.{yaml,yml}', GLOB_BRACE) ?: [] as $file) {
                $messages += array_map('strval', $loader->load($file, $locale, $fileDomain)->all($fileDomain));
            }
        }
        return $this->shipped[$domain][$locale] = $messages;
    }

    /**
     * Compteurs de chaque domaine par langue
     * @return array<string, array<string, array{total: int, untranslated: int, overridden: int, orphan: int}>>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getAllStatistics(): array
    {
        $overrides = [];
        foreach ($this->getOverrideRepository()->findAllKeys() as $row) {
            $overrides[$row['domain']][$row['locale']][$row['key']] = $row['value'];
        }

        $statistics = [];
        foreach ($this->getDomains() as $domain) {
            foreach ($this->getLocales() as $locale) {
                $statistics[$domain][$locale] = $this->countMessages(
                    $domain,
                    $locale,
                    $overrides[$domain][$locale] ?? [],
                );
            }
        }
        return $statistics;
    }

    /**
     * Compteurs d'un domaine par langue
     * @param string $domain
     * @return array<string, array{total: int, untranslated: int, overridden: int, orphan: int}>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getDomainStatistics(string $domain): array
    {
        $statistics = [];
        foreach ($this->getLocales() as $locale) {
            $statistics[$locale] = $this->countMessages(
                $domain,
                $locale,
                array_column($this->getOverrides($domain, $locale), 'value', 'key'),
            );
        }
        return $statistics;
    }

    /**
     * Compteurs d'un domaine dans une langue, avec la date de la dernière modification et la version des
     * modifications
     * @param string $domain
     * @param string $locale
     * @return array{total: int, untranslated: int, overridden: int, orphan: int, updatedAt: ?\DateTimeImmutable,
     *     version: string}
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getSetStatistics(string $domain, string $locale): array
    {
        $overrides = $this->getOverrides($domain, $locale);
        $dates = array_column($overrides, 'updatedAt');
        $fingerprint = array_map(
            fn(array $row) => [$row['key'], $row['value'], $row['updatedAt']->format(DATE_ATOM)],
            $overrides,
        );

        return $this->countMessages($domain, $locale, array_column($overrides, 'value', 'key')) + [
            'updatedAt' => $dates === [] ? null : max($dates),
            'version' => json_encode($fingerprint, JSON_THROW_ON_ERROR),
        ];
    }

    /**
     * Messages d'un domaine dans une langue, dans l'ordre du fichier de référence puis les orphelines, filtrés par
     * texte (clé, valeur ou valeur de référence) et par état
     * @param string $domain
     * @param string $locale
     * @param string|null $search
     * @param TranslationMessageState|null $state
     * @return array<int, array<string, mixed>> voir buildMessage()
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getMessages(
        string $domain,
        string $locale,
        ?string $search = null,
        ?TranslationMessageState $state = null,
    ): array {
        $reference = $this->getShippedMessages($domain, $this->getReferenceLocale());
        $overrides = array_column($this->getOverrides($domain, $locale), null, 'key');
        $referenceValues = $this->getReferenceValues($domain, $locale);

        $keys = array_merge(array_keys($reference), array_diff(array_keys($overrides), array_keys($reference)));
        $messages = [];
        foreach ($keys as $key) {
            $message = $this->buildMessage($domain, $locale, (string) $key, $overrides[$key] ?? null, $referenceValues);
            if ($this->matches($message, $search, $state)) {
                $messages[] = $message;
            }
        }
        return $messages;
    }

    /**
     * Un message, null pour une clé ni livrée ni modifiée
     * @param string $domain
     * @param string $locale
     * @param string $key
     * @return array<string, mixed>|null voir buildMessage()
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findMessage(string $domain, string $locale, string $key): ?array
    {
        if (!$this->exists($domain, $locale)) {
            return null;
        }
        $override = array_column($this->getOverrides($domain, $locale), null, 'key')[$key] ?? null;
        $reference = $this->getShippedMessages($domain, $this->getReferenceLocale());
        if ($override === null && !array_key_exists($key, $reference)) {
            return null;
        }
        return $this->buildMessage($domain, $locale, $key, $override, $this->getReferenceValues($domain, $locale));
    }

    /**
     * Erreur d'une valeur envoyée pour une clé, null si elle est acceptée : clé du domaine, texte non vide, ICU
     * valide et mêmes paramètres que la valeur livrée de référence
     * @param string $domain
     * @param string $locale
     * @param string $key
     * @param string $value
     * @return TranslatableMessage|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function validateValue(string $domain, string $locale, string $key, string $value): ?TranslatableMessage
    {
        $reference = $this->getShippedMessages($domain, $this->getReferenceLocale());
        if (!array_key_exists($key, $reference)) {
            return t('translation.error.key_unknown', domain: 'translation');
        }
        if (trim($value) === '') {
            return t('translation.error.value_blank', domain: 'translation');
        }
        if (\MessageFormatter::create($locale, $value) === null) {
            return t('translation.error.icu', domain: 'translation');
        }

        $expected = IcuParameterReader::read($reference[$key]);
        $parameters = IcuParameterReader::read($value);
        $missing = array_diff($expected, $parameters);
        if ($missing !== []) {
            return t(
                'translation.error.parameter_missing',
                ['count' => count($missing), 'parameters' => $this->formatParameters($missing)],
                'translation',
            );
        }
        $unknown = array_diff($parameters, $expected);
        if ($unknown !== []) {
            return t(
                'translation.error.parameter_unknown',
                ['count' => count($unknown), 'parameters' => $this->formatParameters($unknown)],
                'translation',
            );
        }
        return null;
    }

    /**
     * Enregistre les valeurs d'un domaine dans une langue, déjà contrôlées : une valeur identique à la valeur
     * livrée retire la modification
     * @param string $domain
     * @param string $locale
     * @param array<string, string> $values valeur par clé
     * @param User|null $user auteur de la modification
     * @return string[] clés dont la valeur servie a changé
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function saveMessages(string $domain, string $locale, array $values, ?User $user): array
    {
        $repository = $this->getOverrideRepository();
        $shipped = $this->getShippedMessages($domain, $locale);
        $changed = [];

        foreach ($values as $key => $value) {
            $key = (string) $key;
            $override = $repository->findOneBy(['domain' => $domain, 'locale' => $locale, 'key' => $key]);
            if ($value === ($shipped[$key] ?? null)) {
                if ($override !== null) {
                    $repository->remove($override);
                    $changed[] = $key;
                }
                continue;
            }
            if ($override === null) {
                $override = (new TranslationOverride())->setDomain($domain)->setLocale($locale)->setKey($key);
            } elseif ($override->getValue() === $value) {
                continue;
            }
            $repository->save($override->setValue($value)->setUpdatedBy($user));
            $changed[] = $key;
        }

        $this->getEntityManager()->flush();
        $this->clearTranslationCache();
        return $changed;
    }

    /**
     * Supprime la modification d'une clé : la valeur livrée est de nouveau servie
     * @param string $domain
     * @param string $locale
     * @param string $key
     * @return bool faux si la clé n'était pas modifiée
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function deleteOverride(string $domain, string $locale, string $key): bool
    {
        $repository = $this->getOverrideRepository();
        $override = $repository->findOneBy(['domain' => $domain, 'locale' => $locale, 'key' => $key]);
        if ($override === null) {
            return false;
        }
        $repository->remove($override, true);
        $this->clearTranslationCache();
        return true;
    }

    /**
     * Supprime les catalogues compilés : Symfony recompile un catalogue absent à sa prochaine lecture
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function clearTranslationCache(): void
    {
        (new Filesystem())->remove($this->getParameterBag()->get('kernel.cache_dir') . '/translations');
    }

    /**
     * Message d'une clé : valeur servie, livrée et de référence, paramètres ICU à garder, état et dernière
     * modification
     * @param string $domain
     * @param string $locale
     * @param string $key
     * @param array<string, mixed>|null $override ligne de findByDomainAndLocale()
     * @param array<string, string> $referenceValues valeur servie de chaque clé dans la langue de référence
     * @return array{domain: string, locale: string, key: string, value: ?string, sourceValue: ?string,
     *     referenceValue: ?string, parameters: string[], untranslated: bool, overridden: bool, orphan: bool,
     *     updatedAt: ?\DateTimeImmutable, authorId: ?int, authorLogin: ?string}
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function buildMessage(
        string $domain,
        string $locale,
        string $key,
        ?array $override,
        array $referenceValues,
    ): array {
        $referenceLocale = $this->getReferenceLocale();
        $shippedReference = $this->getShippedMessages($domain, $referenceLocale)[$key] ?? null;
        $source = $this->getShippedMessages($domain, $locale)[$key] ?? null;
        $orphan = $shippedReference === null;
        $value = $override['value'] ?? $source;

        return [
            'domain' => $domain,
            'locale' => $locale,
            'key' => $key,
            'value' => $this->isUntranslated($value) && $override === null ? null : $value,
            'sourceValue' => $this->isUntranslated($source) ? null : $source,
            'referenceValue' => $orphan ? null : $referenceValues[$key] ?? $shippedReference,
            'parameters' => $orphan ? [] : IcuParameterReader::read($shippedReference),
            'untranslated' => !$orphan && $this->isUntranslated($value),
            'overridden' => $override !== null,
            'orphan' => $orphan,
            'updatedAt' => $override['updatedAt'] ?? null,
            'authorId' => $override['authorId'] ?? null,
            'authorLogin' => $override['authorLogin'] ?? null,
        ];
    }

    /**
     * Compteurs d'un domaine dans une langue
     * @param string $domain
     * @param string $locale
     * @param array<string, string> $overrides valeur modifiée par clé
     * @return array{total: int, untranslated: int, overridden: int, orphan: int}
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function countMessages(string $domain, string $locale, array $overrides): array
    {
        $reference = $this->getShippedMessages($domain, $this->getReferenceLocale());
        $shipped = $this->getShippedMessages($domain, $locale);

        $untranslated = 0;
        foreach (array_keys($reference) as $key) {
            if ($this->isUntranslated($overrides[$key] ?? ($shipped[$key] ?? null))) {
                $untranslated++;
            }
        }
        $orphan = count(array_diff_key($overrides, $reference));

        return [
            'total' => count($reference),
            'untranslated' => $untranslated,
            'overridden' => count($overrides) - $orphan,
            'orphan' => $orphan,
        ];
    }

    /**
     * Indique si le message correspond à la recherche et à l'état demandés
     * @param array<string, mixed> $message
     * @param string|null $search
     * @param TranslationMessageState|null $state
     * @return bool
     */
    private function matches(array $message, ?string $search, ?TranslationMessageState $state): bool
    {
        $inState = match ($state) {
            null => true,
            TranslationMessageState::UNTRANSLATED => $message['untranslated'],
            TranslationMessageState::OVERRIDDEN => $message['overridden'] && !$message['orphan'],
            TranslationMessageState::ORPHAN => $message['orphan'],
        };
        if (!$inState || $search === null || $search === '') {
            return $inState;
        }
        foreach ([$message['key'], $message['value'], $message['referenceValue']] as $text) {
            if ($text !== null && mb_stripos($text, $search) !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Valeur absente, vide ou laissée avec le marqueur `__` de translation:extract
     * @param string|null $value
     * @return bool
     */
    private function isUntranslated(?string $value): bool
    {
        return $value === null || trim($value) === '' || str_starts_with($value, '__');
    }

    /**
     * Paramètres écrits comme dans un message : {count}, {name}
     * @param string[] $parameters
     * @return string
     */
    private function formatParameters(array $parameters): string
    {
        return implode(', ', array_map(fn(string $parameter) => '{' . $parameter . '}', $parameters));
    }

    /**
     * Valeurs servies dans la langue de référence, modifications comprises
     * @param string $domain
     * @param string $locale langue des messages lus
     * @return array<string, string>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getReferenceValues(string $domain, string $locale): array
    {
        $referenceLocale = $this->getReferenceLocale();
        $values = $this->getShippedMessages($domain, $referenceLocale);
        if ($locale === $referenceLocale) {
            return $values;
        }
        return array_column($this->getOverrides($domain, $referenceLocale), 'value', 'key') + $values;
    }

    /**
     * Modifications d'un domaine dans une langue
     * @param string $domain
     * @param string $locale
     * @return array<int, array{key: string, value: string, updatedAt: \DateTimeImmutable, authorId: ?int,
     *     authorLogin: ?string}>
     */
    private function getOverrides(string $domain, string $locale): array
    {
        return $this->getOverrideRepository()->findByDomainAndLocale($domain, $locale);
    }

    /**
     * @return TranslationOverrideRepository
     */
    private function getOverrideRepository(): TranslationOverrideRepository
    {
        /** @var TranslationOverrideRepository $repository */
        $repository = $this->getRepository(TranslationOverride::class);
        return $repository;
    }
}
