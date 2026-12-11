<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Processor de POST /admin/consent_resets : enregistre la date de la nouvelle demande de consentement
 */

namespace App\Api\V2\State\Processor\Admin\System\SystemOption;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Resource\Admin\System\SystemOption\AdminConsentReset;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Service\Api\Admin\System\SystemOption\ApiAdminSystemOptionService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @extends AbstractAdminProcessor<null, AdminConsentReset>
 */
final class CreateAdminConsentResetProcessor extends AbstractAdminProcessor
{
    public function __construct(private readonly ApiAdminSystemOptionService $systemOptionService) {}

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminConsentReset
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminConsentReset
    {
        $reset = new AdminConsentReset();
        $reset->resetAt = $this->systemOptionService->resetConsent();
        return $reset;
    }
}
