<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Masque ou réaffiche le guide de configuration de l'utilisateur de la session
 */

namespace App\Api\V2\State\Processor\Admin\Global\Dashboard;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\Global\Dashboard\UpdateSetupGuideInput;
use App\Api\V2\Resource\Admin\Global\Dashboard\AdminSetupGuide;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Api\V2\State\Provider\Admin\Global\Dashboard\AdminSetupGuideProvider;
use App\Service\Api\Admin\Global\Dashboard\ApiAdminDashboardService;

/**
 * @extends AbstractAdminProcessor<UpdateSetupGuideInput, AdminSetupGuide>
 */
final class UpdateAdminSetupGuideProcessor extends AbstractAdminProcessor
{
    public function __construct(
        private readonly ApiAdminDashboardService $dashboardService,
        private readonly AdminSetupGuideProvider $setupGuideProvider,
    ) {}

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminSetupGuide
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminSetupGuide
    {
        $user = $this->setupGuideProvider->getUser();
        $this->dashboardService->setSetupGuideDismissed($user, (bool) $data->dismissed);
        return $this->setupGuideProvider->map($user);
    }

    /**
     * Choix enregistré, le guide n'ayant pas d'identifiant
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return $resource instanceof AdminSetupGuide ? ($resource->dismissed ? 'dismissed' : 'shown') : null;
    }
}
