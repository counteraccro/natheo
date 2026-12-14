<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : valeurs proposées par les filtres du journal des actions
 */

namespace App\Api\V2\Resource\Admin\System\ActionLog;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\State\Provider\Admin\System\ActionLog\AdminActionLogFilterValuesProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminActionLogFilterValues',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::LOG->value],
        normalizationContext: ['groups' => ['admin_action_log_filter_values:read', AdminAuthor::GROUP]],
        operations: [
            new Get(
                name: 'admin_action_log_filter_values_get',
                uriTemplate: '/admin/action_log_filter_values',
                openapi: new OpenApiOperation(
                    summary: 'Les valeurs des filtres du journal',
                    description: 'Comptes encore existants, modules et actions présents dans le journal, pour ' .
                        'remplir les listes des filtres.',
                ),
                provider: AdminActionLogFilterValuesProvider::class,
                errors: [],
            ),
        ],
    ),
]
final class AdminActionLogFilterValues
{
    /**
     * Auteurs d'au moins une action, par login
     * @var AdminAuthor[]
     */
    #[ApiProperty(required: true, identifier: false, genId: false)]
    #[Groups(['admin_action_log_filter_values:read'])]
    public array $users = [];

    /**
     * @var string[]
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_action_log_filter_values:read'])]
    public array $modules = [];

    /**
     * @var string[]
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_action_log_filter_values:read'])]
    public array $actions = [];
}
