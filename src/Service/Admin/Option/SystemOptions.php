<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture et écriture des options système, une valeur absente de la base vaut celle de sa définition
 */

namespace App\Service\Admin\Option;

use App\Entity\Admin\System\OptionSystem;
use App\Enum\Admin\System\Option\OptionScope;
use App\Enum\Admin\System\Option\SystemOption;
use App\Repository\Admin\System\OptionSystemRepository;
use App\Service\Global\SupportedLocales;
use Doctrine\DBAL\Exception as DbalException;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Service\ResetInterface;

final class SystemOptions implements ResetInterface
{
    /**
     * Valeurs enregistrées indexées par clé, lues en une requête au premier appel
     * @var array<string, string>|null
     */
    private ?array $stored = null;

    public function __construct(
        private readonly OptionRegistry $registry,
        private readonly OptionSystemRepository $repository,
        private readonly EventDispatcherInterface $dispatcher,
        private readonly SupportedLocales $supportedLocales,
        #[Autowire('%app.installed%')] private readonly bool $installed,
    ) {}

    public function reset(): void
    {
        $this->stored = null;
    }

    /**
     * Définition d'une option système
     * @param \BackedEnum $key
     * @return OptionDefinition
     */
    public function definition(\BackedEnum $key): OptionDefinition
    {
        return $this->registry->get(OptionScope::SYSTEM, $key);
    }

    /**
     * Valeur typée d'une option : booléen ou chaîne, texte de la langue par défaut pour une option traduisible.
     * Une valeur enregistrée devenue invalide (choix retiré) vaut la valeur par défaut
     * @param \BackedEnum $key
     * @return bool|string
     */
    public function get(\BackedEnum $key): bool|string
    {
        $definition = $this->definition($key);
        if ($definition->translatable) {
            return $this->translated($key);
        }
        $stored = $this->getStored()[$definition->getId()] ?? null;
        if ($stored === null) {
            return $definition->default;
        }
        $value = $definition->fromStorage($stored);
        return $definition->validate($value, false) === null ? $value : $definition->default;
    }

    /**
     * @param \BackedEnum $key
     * @return bool
     */
    public function bool(\BackedEnum $key): bool
    {
        return (bool) $this->get($key);
    }

    /**
     * @param \BackedEnum $key
     * @return int
     */
    public function int(\BackedEnum $key): int
    {
        return (int) $this->get($key);
    }

    /**
     * @param \BackedEnum $key
     * @return string
     */
    public function string(\BackedEnum $key): string
    {
        return (string) $this->get($key);
    }

    /**
     * Langue par défaut du site
     * @return string
     */
    public function defaultLanguage(): string
    {
        return $this->string(SystemOption::DEFAULT_LANGUAGE);
    }

    /**
     * Textes par langue d'une option traduisible, sans les langues vides
     * @param \BackedEnum $key
     * @return array<string, string>
     */
    public function translations(\BackedEnum $key): array
    {
        $stored = $this->getStored()[$this->definition($key)->getId()] ?? '';
        if ($stored === '') {
            return [];
        }
        $decoded = json_decode($stored, true);
        if (!is_array($decoded) || array_is_list($decoded)) {
            return [$this->defaultLanguage() => $stored];
        }
        return array_filter($decoded, fn(mixed $value) => is_string($value) && $value !== '');
    }

    /**
     * Texte d'une option traduisible dans une langue ; vide, il reprend celui de la langue par défaut, puis le
     * premier texte renseigné. Une option non traduisible renvoie sa valeur
     * @param \BackedEnum $key
     * @param string|null $locale langue par défaut du site si null
     * @return string
     */
    public function translated(\BackedEnum $key, ?string $locale = null): string
    {
        if (!$this->definition($key)->translatable) {
            return $this->string($key);
        }
        $translations = $this->translations($key);
        $default = $this->defaultLanguage();
        return $translations[$locale ?? $default] ?? ($translations[$default] ?? (reset($translations) ?: ''));
    }

    /**
     * Indique si l'option garde sa valeur par défaut
     * @param \BackedEnum $key
     * @return bool
     */
    public function isDefault(\BackedEnum $key): bool
    {
        $definition = $this->definition($key);
        return $definition->translatable ? $this->translations($key) === [] : $this->get($key) === $definition->default;
    }

    /**
     * Erreur d'une valeur pour une option, null si elle peut être enregistrée
     * @param \BackedEnum $key
     * @param mixed $value tableau par langue pour une option traduisible
     * @return string|null une constante OptionDefinition::ERROR_*
     */
    public function validate(\BackedEnum $key, mixed $value): ?string
    {
        $definition = $this->definition($key);
        if ($definition->translatable) {
            return $definition->validateTranslations(
                $value,
                $this->supportedLocales->getAll(),
                $this->defaultLanguage(),
            );
        }
        return $definition->validate($value);
    }

    /**
     * Enregistre la valeur d'une option et envoie OptionChangedEvent
     * @param \BackedEnum $key
     * @param bool|string|array<string, string> $value tableau par langue pour une option traduisible
     * @return void
     * @throws \InvalidArgumentException pour une valeur invalide
     */
    public function set(\BackedEnum $key, bool|string|array $value): void
    {
        $error = $this->validate($key, $value);
        if ($error !== null) {
            throw new \InvalidArgumentException(
                sprintf('Valeur invalide pour l\'option « %s » : %s', $key->value, $error),
            );
        }

        $definition = $this->definition($key);
        $previous = $definition->translatable ? $this->translations($key) : $this->get($key);
        if (is_array($value)) {
            $value = array_filter($value, fn(string $text) => $text !== '');
        }

        $option =
            $this->repository->findOneBy(['key' => $definition->getId()]) ??
            (new OptionSystem())->setKey($definition->getId());
        $option->setValue($definition->toStorage($value));
        $this->repository->save($option, true);
        $this->reset();

        $this->dispatcher->dispatch(new OptionChangedEvent($definition, $previous, $value));
    }

    /**
     * @return array<string, string>
     */
    private function getStored(): array
    {
        if ($this->stored !== null) {
            return $this->stored;
        }
        try {
            $rows = $this->repository
                ->createQueryBuilder('o')
                ->select('o.key', 'o.value')
                ->getQuery()
                ->getArrayResult();
        } catch (DbalException $exception) {
            if ($this->installed && !($exception instanceof TableNotFoundException)) {
                throw $exception;
            }
            // Base pas encore installée : les valeurs par défaut s'appliquent
            $rows = [];
        }
        return $this->stored = array_map('strval', array_column($rows, 'value', 'key'));
    }
}
