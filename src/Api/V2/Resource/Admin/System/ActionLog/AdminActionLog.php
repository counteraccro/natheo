<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : action enregistrée dans le journal du back-office
 */

namespace App\Api\V2\Resource\Admin\System\ActionLog;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Filter\Admin\DateFilter;
use App\Api\V2\Filter\Admin\IdentifierFilter;
use App\Api\V2\Filter\Admin\KeywordFilter;
use App\Api\V2\Filter\Admin\SearchFilter;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\State\Provider\Admin\System\ActionLog\AdminActionLogCollectionProvider;
use App\Api\V2\State\Provider\Admin\System\ActionLog\AdminActionLogProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminActionLog',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::LOG->value],
        normalizationContext: ['groups' => ['admin_action_log:read', AdminAuthor::GROUP]],
        operations: [
            new GetCollection(
                name: 'admin_action_log_get_collection',
                uriTemplate: '/admin/action_logs',
                errors: [ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Le journal des actions',
                    description: 'Écritures faites depuis le back-office, de la plus récente à la plus ancienne. ' .
                        'changes donne les noms des champs modifiés par une modification, jamais leurs valeurs.',
                ),
                provider: AdminActionLogCollectionProvider::class,
                parameters: [
                    SearchFilter::PARAMETER => new QueryParameter(
                        filter: SearchFilter::class,
                        properties: ['label', 'resourceId'],
                        description: 'Recherche dans le libellé et l\'identifiant de l\'élément, sans tenir compte ' .
                            'de la casse',
                    ),
                    'user' => new QueryParameter(
                        filter: IdentifierFilter::class,
                        property: 'user',
                        description: 'Actions d\'un compte',
                    ),
                    'module' => new QueryParameter(
                        filter: KeywordFilter::class,
                        property: 'module',
                        description: 'Actions d\'un module',
                    ),
                    'action' => new QueryParameter(
                        filter: KeywordFilter::class,
                        property: 'action',
                        description: 'Type d\'action (create, update, delete, enable, disable ou action du module)',
                    ),
                    'resource' => new QueryParameter(
                        filter: KeywordFilter::class,
                        property: 'resource',
                        description: 'Ressource de l\'API concernée',
                    ),
                    'resourceId' => new QueryParameter(
                        filter: KeywordFilter::class,
                        property: 'resourceId',
                        description: 'Identifiant de l\'élément, avec resource pour suivre un élément',
                    ),
                    'from' => new QueryParameter(
                        filter: DateFilter::class,
                        property: 'createdAt',
                        description: 'Premier jour inclus (AAAA-MM-JJ)',
                    ),
                    'to' => new QueryParameter(
                        filter: DateFilter::class,
                        property: 'createdAt',
                        description: 'Dernier jour inclus (AAAA-MM-JJ)',
                    ),
                ],
            ),
            new Get(
                name: 'admin_action_log_get',
                uriTemplate: '/admin/action_logs/{id}',
                requirements: ['id' => '\d+'],
                errors: [NotFoundException::class],
                openapi: new OpenApiOperation(summary: 'Une action du journal'),
                provider: AdminActionLogProvider::class,
            ),
        ],
    ),
]
final class AdminActionLog
{
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_action_log:read'])]
    public int $id = 0;

    /**
     * Date de l'action (ISO 8601)
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_action_log:read'])]
    public string $createdAt = '';

    /**
     * Auteur, null s'il a été supprimé depuis
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_action_log:read'])]
    public ?AdminAuthor $user = null;

    /**
     * Compte d'origine quand l'action est faite en se faisant passer pour l'auteur
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_action_log:read'])]
    public ?AdminAuthor $impersonator = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_action_log:read'])]
    public string $module = '';

    #[ApiProperty(required: true)]
    #[Groups(['admin_action_log:read'])]
    public string $action = '';

    /**
     * Ressource de l'API concernée
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_action_log:read'])]
    public string $resource = '';

    #[ApiProperty(required: true)]
    #[Groups(['admin_action_log:read'])]
    public ?string $resourceId = null;

    /**
     * Libellé de l'élément au moment de l'action
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_action_log:read'])]
    public ?string $label = null;

    #[ApiProperty(required: true)]
    #[Groups(['admin_action_log:read'])]
    public ?string $ip = null;

    /**
     * Noms des champs modifiés d'une modification, null pour les autres actions
     * @var string[]|null
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_action_log:read'])]
    public ?array $changes = null;
}
