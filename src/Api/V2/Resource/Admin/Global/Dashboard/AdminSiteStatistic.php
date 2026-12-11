<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : statistique du site affichée par le tableau de bord
 */

namespace App\Api\V2\Resource\Admin\Global\Dashboard;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Provider\Admin\Global\Dashboard\AdminSiteStatisticProvider;
use App\Enum\Admin\Global\Dashboard\SiteStatistic;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminSiteStatistic',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::DASHBOARD->value],
        normalizationContext: ['groups' => ['admin_site_statistic:read']],
        provider: AdminSiteStatisticProvider::class,
        operations: [
            new GetCollection(
                name: 'admin_site_statistic_get_collection',
                uriTemplate: '/admin/site_statistics',
                paginationEnabled: false,
                errors: [],
                openapi: new OpenApiOperation(
                    summary: 'Les statistiques du site',
                    description: 'Une statistique par module visible de l\'utilisateur, calculée à chaque appel.',
                ),
            ),
            new Get(
                name: 'admin_site_statistic_get',
                uriTemplate: '/admin/site_statistics/{id}',
                requirements: ['id' => '[a-z_]+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(
                    summary: 'Une statistique du site',
                    description: '404 pour une statistique inconnue ou dont le module n\'est pas visible.',
                ),
            ),
        ],
    ),
]
final class AdminSiteStatistic
{
    /**
     * @param string $id slug de SiteStatistic
     * @param int $value
     * @param string $module module de la statistique
     */
    public function __construct(
        #[
            ApiProperty(
                required: true,
                identifier: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => SiteStatistic::class],
            ),
        ]
        #[Groups(['admin_site_statistic:read'])] public string $id = '',
        #[ApiProperty(required: true)] #[Groups(['admin_site_statistic:read'])] public int $value = 0,
        #[ApiProperty(required: true)] #[Groups(['admin_site_statistic:read'])] public string $module = '',
    ) {}
}
