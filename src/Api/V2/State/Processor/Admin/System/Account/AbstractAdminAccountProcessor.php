<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Base des processors du compte de l'utilisateur de la session, écritures absentes du journal
 */

namespace App\Api\V2\State\Processor\Admin\System\Account;

use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Api\V2\State\Provider\Admin\System\Account\AdminAccountProvider;
use App\Service\Api\Admin\System\User\ApiAdminAccountService;

abstract class AbstractAdminAccountProcessor extends AbstractAdminProcessor
{
    public function __construct(
        protected readonly ApiAdminAccountService $accountService,
        protected readonly AdminAccountProvider $accountProvider,
    ) {}

    /**
     * Données de l'utilisateur lui-même : rien dans le journal
     * @return bool
     */
    protected function isLogged(): bool
    {
        return false;
    }
}
