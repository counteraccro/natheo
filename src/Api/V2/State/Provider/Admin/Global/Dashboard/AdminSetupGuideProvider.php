<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider du guide de configuration de l'utilisateur de la session
 */

namespace App\Api\V2\State\Provider\Admin\Global\Dashboard;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Output\Admin\Global\Dashboard\AdminSetupCheck;
use App\Api\V2\Resource\Admin\Global\Dashboard\AdminSetupGuide;
use App\Api\V2\Security\CurrentUserResolver;
use App\Entity\Admin\System\User;
use App\Service\Api\Admin\Global\Dashboard\ApiAdminDashboardService;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminSetupGuide>
 */
final readonly class AdminSetupGuideProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminDashboardService $dashboardService,
        private CurrentUserResolver $currentUserResolver,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminSetupGuide
     * @throws ForbiddenException sans session ou sans les modules des options système et des tokens d'API
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminSetupGuide
    {
        return $this->map($this->getUser());
    }

    /**
     * Guide de l'utilisateur, partagé avec le processor
     * @param User $user
     * @return AdminSetupGuide
     */
    public function map(User $user): AdminSetupGuide
    {
        $guide = new AdminSetupGuide();
        $guide->dismissed = $this->dashboardService->isSetupGuideDismissed($user);
        foreach ($this->dashboardService->getSetupChecks() as $id => $check) {
            $guide->checks[] = new AdminSetupCheck($id, $check['ok'], $check['tokens'], $check['editable']);
        }
        $guide->complete = array_all($guide->checks, fn(AdminSetupCheck $check) => $check->ok);
        return $guide;
    }

    /**
     * Utilisateur de la session, autorisé à voir le guide
     * @return User
     * @throws ForbiddenException
     */
    public function getUser(): User
    {
        $user = $this->currentUserResolver->requireSession()->getUser();
        if (!$this->dashboardService->canSeeSetupGuide()) {
            throw new ForbiddenException(
                $this->translator->trans('dashboard.error.setup_guide_forbidden', domain: 'dashboard'),
            );
        }
        return $user;
    }
}
