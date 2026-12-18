<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Traite POST /installation/site_check et /installation/account_check, déjà validés par leur entrée
 */

namespace App\Api\V2\State\Processor\Installation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Api\V2\Input\Installation\InstallationAccountInput;
use App\Api\V2\Input\Installation\InstallationSiteInput;

/**
 * @implements ProcessorInterface<InstallationSiteInput|InstallationAccountInput, null>
 */
final readonly class CheckInstallationInputProcessor implements ProcessorInterface
{
    /**
     * @param InstallationSiteInput|InstallationAccountInput $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return null
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        return null;
    }
}
