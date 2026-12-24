<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider des statistiques du site, limitées aux modules visibles de l'utilisateur
 */

namespace App\Api\V2\State\Provider\Admin\Global\Dashboard;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Resource\Admin\Global\Dashboard\AdminSiteStatistic;
use App\Enum\Admin\Global\Dashboard\SiteStatistic;
use App\Service\Api\Admin\Global\Dashboard\ApiAdminDashboardService;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class AdminSiteStatisticProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminDashboardService $dashboardService,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminSiteStatistic[]|AdminSiteStatistic
     * @throws NotFoundException statistique inconnue ou dont le module n'est pas visible
     */
    public function provide(
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): array|AdminSiteStatistic {
        $values = $this->dashboardService->getSiteStatistics();
        if ($operation instanceof CollectionOperationInterface) {
            return array_map(fn(string $id) => $this->map($id, $values[$id]), array_keys($values));
        }

        $id = (string) ($uriVariables['id'] ?? '');
        if (!isset($values[$id])) {
            throw new NotFoundException(
                $this->translator->trans('dashboard.error.statistic_not_found', domain: 'dashboard'),
            );
        }
        return $this->map($id, $values[$id]);
    }

    /**
     * @param string $id slug de SiteStatistic
     * @param int $value
     * @return AdminSiteStatistic
     */
    private function map(string $id, int $value): AdminSiteStatistic
    {
        return new AdminSiteStatistic($id, $value, (string) SiteStatistic::tryFromSlug($id)?->getModule()->value);
    }
}
