<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Options de l'utilisateur lues et modifiées par l'API d'administration
 */

namespace App\Service\Api\Admin\System\UserOption;

use App\Api\V2\Exception\PreconditionFailedException;
use App\Api\V2\Mapper\Admin\Global\Option\AdminOptionMapper;
use App\Api\V2\Resource\Admin\System\UserOption\AdminUserOption;
use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Option\OptionScope;
use App\Service\Admin\Option\OptionDefinition;
use App\Service\Api\AppApiService;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiAdminUserOptionService extends AppApiService
{
    /**
     * Options de l'utilisateur, dans l'ordre du registre
     * @param User $user
     * @return AdminUserOption[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getOptions(User $user): array
    {
        return array_values(
            array_map(
                fn(OptionDefinition $definition) => $this->map($user, $definition),
                $this->getOptionRegistry()->getOptions(OptionScope::USER),
            ),
        );
    }

    /**
     * Option de l'utilisateur, null si la clé est inconnue
     * @param User $user
     * @param string $id
     * @return AdminUserOption|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getOption(User $user, string $id): ?AdminUserOption
    {
        $definition = $this->getOptionRegistry()->find(OptionScope::USER, $id);
        return $definition === null ? null : $this->map($user, $definition);
    }

    /**
     * Erreur de la valeur d'une option, null si elle peut être enregistrée
     * @param string $id
     * @param mixed $value
     * @return string|null une constante OptionDefinition::ERROR_*
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function validate(string $id, mixed $value): ?string
    {
        $definition = $this->getOptionRegistry()->find(OptionScope::USER, $id);
        if ($definition === null) {
            return OptionDefinition::ERROR_TYPE;
        }
        return $this->getUserOptions()->validate($definition->key, $value);
    }

    /**
     * Enregistre la valeur d'une option de l'utilisateur
     * @param User $user
     * @param string $id
     * @param bool|string $value
     * @return AdminUserOption
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws \InvalidArgumentException pour une option inconnue ou une valeur invalide
     * @throws PreconditionFailedException si la première écriture de l'option est simultanée
     */
    public function update(User $user, string $id, bool|string $value): AdminUserOption
    {
        $definition =
            $this->getOptionRegistry()->find(OptionScope::USER, $id) ??
            throw new \InvalidArgumentException(sprintf('Option « %s » inconnue', $id));
        try {
            $this->getUserOptions()->set($user, $definition->key, $value);
        } catch (UniqueConstraintViolationException) {
            throw $this->concurrentWrite();
        }
        return $this->map($user, $definition);
    }

    /**
     * @param User $user
     * @param OptionDefinition $definition
     * @return AdminUserOption
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function map(User $user, OptionDefinition $definition): AdminUserOption
    {
        return (new AdminOptionMapper($this->getTranslator()))->map(
            new AdminUserOption(),
            $definition,
            $this->getOptionRegistry()->getCategories(OptionScope::USER)[$definition->category],
            $this->getUserOptions()->get($user, $definition->key),
            [],
            [],
        );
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
