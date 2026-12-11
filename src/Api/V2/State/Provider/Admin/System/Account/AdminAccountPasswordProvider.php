<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider du mot de passe de l'utilisateur de la session, qui ne lit rien
 */

namespace App\Api\V2\State\Provider\Admin\System\Account;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Resource\Admin\System\Account\AdminAccountPassword;

final readonly class AdminAccountPasswordProvider implements ProviderInterface
{
    public function __construct(private AdminAccountProvider $accountProvider) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminAccountPassword
     * @throws ForbiddenException sans utilisateur
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminAccountPassword
    {
        $password = new AdminAccountPassword();
        $password->id = (int) $this->accountProvider->requireUser()->getId();
        return $password;
    }
}
