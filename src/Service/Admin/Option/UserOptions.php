<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture et écriture des options d'un utilisateur, une valeur jamais choisie vaut celle de sa définition
 */

namespace App\Service\Admin\Option;

use App\Entity\Admin\System\OptionUser;
use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Option\OptionScope;
use App\Repository\Admin\System\OptionUserRepository;

final readonly class UserOptions
{
    public function __construct(
        private OptionRegistry $registry,
        private OptionUserRepository $repository,
        private SystemOptions $systemOptions,
    ) {}

    /**
     * Définition d'une option utilisateur
     * @param \BackedEnum $key
     * @return OptionDefinition
     */
    public function definition(\BackedEnum $key): OptionDefinition
    {
        return $this->registry->get(OptionScope::USER, $key);
    }

    /**
     * Valeur typée de l'option pour l'utilisateur ; sans choix de sa part, valeur par défaut ou celle de l'option
     * système de defaultFrom, lue à chaque appel
     * @param User $user
     * @param \BackedEnum $key
     * @return bool|string
     */
    public function get(User $user, \BackedEnum $key): bool|string
    {
        $definition = $this->definition($key);
        $stored = $user->getOptionUserByKey($definition->getId())?->getValue();
        if ($stored !== null) {
            $value = $definition->fromStorage($stored);
            if ($definition->validate($value, false) === null) {
                return $value;
            }
        }
        return $definition->defaultFrom !== null
            ? $this->systemOptions->get($definition->defaultFrom)
            : $definition->default;
    }

    /**
     * @param User $user
     * @param \BackedEnum $key
     * @return string
     */
    public function string(User $user, \BackedEnum $key): string
    {
        return (string) $this->get($user, $key);
    }

    /**
     * @param User $user
     * @param \BackedEnum $key
     * @return int
     */
    public function int(User $user, \BackedEnum $key): int
    {
        return (int) $this->get($user, $key);
    }

    /**
     * Erreur d'une valeur pour une option, null si elle peut être enregistrée
     * @param \BackedEnum $key
     * @param mixed $value
     * @return string|null une constante OptionDefinition::ERROR_*
     */
    public function validate(\BackedEnum $key, mixed $value): ?string
    {
        return $this->definition($key)->validate($value);
    }

    /**
     * Enregistre la valeur d'une option de l'utilisateur
     * @param User $user
     * @param \BackedEnum $key
     * @param bool|string $value
     * @return void
     * @throws \InvalidArgumentException pour une valeur invalide
     */
    public function set(User $user, \BackedEnum $key, bool|string $value): void
    {
        $error = $this->validate($key, $value);
        if ($error !== null) {
            throw new \InvalidArgumentException(
                sprintf('Valeur invalide pour l\'option « %s » : %s', $key->value, $error),
            );
        }

        $definition = $this->definition($key);
        $option = $user->getOptionUserByKey($definition->getId());
        if ($option === null) {
            $option = (new OptionUser())->setKey($definition->getId());
            $user->addOptionsUser($option);
        }
        $option->setValue($definition->toStorage($value));
        $this->repository->save($option, true);
    }
}
