<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : nombre de menus par défaut actifs d'une position
 */

namespace App\Api\V2\Resource\Admin\Content\Menu;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Provider\Admin\Content\Menu\AdminMenuDefaultCountProvider;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminMenuDefaultCount',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::MENU->value],
        normalizationContext: ['groups' => ['admin_menu_default_count:read']],
        provider: AdminMenuDefaultCountProvider::class,
        operations: [
            new GetCollection(
                name: 'admin_menu_default_count_get_collection',
                uriTemplate: '/admin/menu_default_counts',
                paginationEnabled: false,
                errors: [],
                openapi: new OpenApiOperation(
                    summary: 'Nombre de menus par défaut actifs par position',
                    description: 'Un élément par position, dans l\'ordre des positions, nombre à 0 compris.',
                ),
            ),
            new Get(
                name: 'admin_menu_default_count_get',
                uriTemplate: '/admin/menu_default_counts/{position}',
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(summary: 'Nombre de menus par défaut actifs d\'une position'),
            ),
        ],
    ),
]
final class AdminMenuDefaultCount
{
    /**
     * @param string $position slug de MenuPosition
     * @param int $count
     */
    public function __construct(
        #[
            ApiProperty(
                required: true,
                identifier: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => MenuPosition::class],
            ),
        ]
        #[Groups(['admin_menu_default_count:read'])] public string $position = '',
        #[ApiProperty(required: true)] #[Groups(['admin_menu_default_count:read'])] public int $count = 0,
    ) {}
}
