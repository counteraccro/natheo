<?php

declare(strict_types=1);
/**
 * Ressource API v2 d'administration : action des options avancées
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Resource\Admin\Tools\AdvancedOption;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\ConflictException;
use App\Api\V2\Exception\InternalServerErrorException;
use App\Api\V2\Input\Admin\Tools\AdvancedOption\CreateAdvancedOptionActionInput;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Processor\Admin\Tools\AdvancedOption\CreateAdminAdvancedOptionActionProcessor;
use App\Enum\Admin\Module\CoreModuleId;
use App\Enum\Admin\Tools\AdvancedOption\AdvancedOptionAction;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminAdvancedOptionAction',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::ADVANCED_OPTION->value],
        operations: [
            new Post(
                name: 'admin_advanced_option_action_post',
                uriTemplate: '/admin/advanced_option_actions',
                status: 200,
                errors: [ConflictException::class, InternalServerErrorException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Lance une action des options avancées',
                    description: 'switch_environment bascule APP_ENV et vide le cache. reset_data recrée la base ' .
                        'avec les données de démonstration, reset_database la supprime : les deux demandent le mode ' .
                        'debug et le nom de la base dans confirmation, reset_data aussi l\'environnement dev. ' .
                        'Action journalisée avant d\'être lancée. 409 quand l\'action n\'est pas permise, 500 quand ' .
                        'une commande échoue.',
                ),
                normalizationContext: ['groups' => ['admin_advanced_option_action:read']],
                input: CreateAdvancedOptionActionInput::class,
                processor: CreateAdminAdvancedOptionActionProcessor::class,
            ),
            new NotExposed(uriTemplate: '/admin/advanced_option_actions/{id}'),
        ],
    ),
]
final class AdminAdvancedOptionAction
{
    #[ApiProperty(identifier: true)]
    public int $id = 0;

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => AdvancedOptionAction::class],
        ),
    ]
    #[Groups(['admin_advanced_option_action:read'])]
    public string $action = '';

    /**
     * Adresse à ouvrir ensuite : connexion après reset_data, site public après reset_database, null sinon
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_advanced_option_action:read'])]
    public ?string $redirect = null;
}
