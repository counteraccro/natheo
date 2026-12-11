<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider de l'avatar de l'utilisateur de la session
 */

namespace App\Api\V2\State\Provider\Admin\System\Account;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Resource\Admin\System\Account\AdminAccountAvatar;

final readonly class AdminAccountAvatarProvider implements ProviderInterface
{
    public function __construct(private AdminAccountProvider $accountProvider) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminAccountAvatar
     * @throws ForbiddenException sans utilisateur
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminAccountAvatar
    {
        $avatar = new AdminAccountAvatar();
        $avatar->avatar = $this->accountProvider->map($this->accountProvider->requireUser())->avatar;
        return $avatar;
    }
}
