<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options système lues et modifiées par l'API d'administration
 */

namespace App\Service\Api\Admin\System\SystemOption;

use App\Api\V2\Input\Admin\System\SystemOption\UpdateSystemOptionInput;
use App\Api\V2\Exception\PreconditionFailedException;
use App\Api\V2\Mapper\Admin\Global\Option\AdminOptionMapper;
use App\Api\V2\Resource\Admin\System\SystemOption\AdminSystemOption;
use App\Enum\Admin\System\Option\OptionScope;
use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Admin\Option\OptionDefinition;
use App\Service\Api\AppApiService;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiAdminSystemOptionService extends AppApiService
{
    /**
     * Options visibles par l'utilisateur, dans l'ordre des catégories puis des positions
     * @return AdminSystemOption[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getOptions(): array
    {
        $options = [];
        foreach ($this->getOptionRegistry()->getOptions(OptionScope::SYSTEM) as $definition) {
            if ($this->isVisible($definition)) {
                $options[] = $this->map($definition);
            }
        }
        return $options;
    }

    /**
     * Définition d'une option, null si la clé est inconnue
     * @param string $id
     * @return OptionDefinition|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function find(string $id): ?OptionDefinition
    {
        return $this->getOptionRegistry()->find(OptionScope::SYSTEM, $id);
    }

    /**
     * Indique si l'utilisateur peut voir et modifier l'option : rôle demandé et module actif
     * @param OptionDefinition $definition
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function isVisible(OptionDefinition $definition): bool
    {
        return ($definition->role === null || $this->getSecurity()->isGranted($definition->role)) &&
            ($definition->module === null || $this->getAdminMenuBuilder()->isModuleVisible($definition->module));
    }

    /**
     * Ressource d'une option
     * @param OptionDefinition $definition
     * @return AdminSystemOption
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function map(OptionDefinition $definition): AdminSystemOption
    {
        $systemOptions = $this->getSystemOptions();
        $locales = $this->getSupportedLocales();
        $default = $systemOptions->defaultLanguage();
        // Langue par défaut du site en premier onglet
        usort($locales, fn(string $a, string $b) => ($b === $default) <=> ($a === $default));

        return (new AdminOptionMapper($this->getTranslator()))->map(
            new AdminSystemOption(),
            $definition,
            $this->getOptionRegistry()->getCategories(OptionScope::SYSTEM)[$definition->category],
            $definition->translatable ? '' : $systemOptions->get($definition->key),
            $definition->translatable ? $systemOptions->translations($definition->key) : [],
            $locales,
        );
    }

    /**
     * Erreur de la saisie, null si elle peut être enregistrée
     * @param OptionDefinition $definition
     * @param UpdateSystemOptionInput $input
     * @return string|null une constante OptionDefinition::ERROR_*
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function validate(OptionDefinition $definition, UpdateSystemOptionInput $input): ?string
    {
        return $this->getSystemOptions()->validate($definition->key, $this->getValue($definition, $input));
    }

    /**
     * Enregistre la saisie d'une option valide
     * @param OptionDefinition $definition
     * @param UpdateSystemOptionInput $input
     * @return AdminSystemOption
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws PreconditionFailedException si la première écriture de l'option est simultanée
     */
    public function update(OptionDefinition $definition, UpdateSystemOptionInput $input): AdminSystemOption
    {
        try {
            $this->getSystemOptions()->set($definition->key, $this->getValue($definition, $input));
        } catch (UniqueConstraintViolationException) {
            throw $this->concurrentWrite();
        }
        return $this->map($definition);
    }

    /**
     * Redemande le consentement aux scripts du site public : les choix faits avant maintenant ne valent plus
     * @return \DateTimeImmutable date enregistrée
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function resetConsent(): \DateTimeImmutable
    {
        $date = new \DateTimeImmutable();
        $this->getSystemOptions()->set(SystemOption::CONSENT_RESET_AT, $date->format(DATE_ATOM));
        return $date;
    }

    /**
     * Valeur saisie : textes par langue pour une option traduisible, valeur sinon
     * @param OptionDefinition $definition
     * @param UpdateSystemOptionInput $input
     * @return mixed
     */
    private function getValue(OptionDefinition $definition, UpdateSystemOptionInput $input): mixed
    {
        if (!$definition->translatable) {
            return $input->value;
        }
        if (!is_array($input->translations)) {
            return null;
        }
        $translations = [];
        foreach ($input->translations as $translation) {
            if (!is_array($translation) || !is_string($translation['locale'] ?? null)) {
                return null;
            }
            $translations[$translation['locale']] = $translation['value'] ?? null;
        }
        return $translations;
    }

    /**
     * Première écriture de l'option faite au même moment par un autre appel
     * @return PreconditionFailedException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function concurrentWrite(): PreconditionFailedException
    {
        return new PreconditionFailedException(
            $this->getTranslator()->trans('api_errors.precondition.failed', domain: 'api_errors'),
        );
    }
}
