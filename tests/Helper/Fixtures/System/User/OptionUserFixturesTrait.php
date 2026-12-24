<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Options utilisateur des tests
 */

namespace App\Tests\Helper\Fixtures\System\User;

use App\Entity\Admin\System\OptionUser;
use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Option\UserOption;
use App\Service\Admin\Option\UserOptions;
use App\Tests\Helper\FakerTrait;

trait OptionUserFixturesTrait
{
    use FakerTrait;

    /**
     * Créer une ligne d'option utilisateur, sans contrôle de sa valeur
     * @param User|null $user
     * @param array $customData
     * @param bool $persist
     * @return OptionUser
     */
    public function createOptionUser(?User $user = null, array $customData = [], bool $persist = true): OptionUser
    {
        if ($user === null) {
            $user = $this->createUser();
        }
        $data = [
            'user' => $user,
            'key' => self::getFaker()->text(),
            'value' => self::getFaker()->text(),
        ];

        $option = $this->initEntity(OptionUser::class, array_merge($data, $customData));
        $user->addOptionsUser($option);
        if ($persist) {
            $this->persistAndFlush($option);
        }
        return $option;
    }

    /**
     * Enregistre la valeur d'une option de l'utilisateur, validée par sa définition
     * @param User $user
     * @param UserOption $key
     * @param bool|string $value
     * @return void
     */
    public function setUserOption(User $user, UserOption $key, bool|string $value): void
    {
        $this->container->get(UserOptions::class)->set($user, $key, $value);
    }
}
