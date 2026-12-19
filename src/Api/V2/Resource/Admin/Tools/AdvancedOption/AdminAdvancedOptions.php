<?php

declare(strict_types=1);
/**
 * Ressource API v2 d'administration : état des options avancées
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Resource\Admin\Tools\AdvancedOption;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Provider\Admin\Tools\AdvancedOption\AdminAdvancedOptionsProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminAdvancedOptions',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::ADVANCED_OPTION->value],
        operations: [
            new Get(
                name: 'admin_advanced_options_get',
                uriTemplate: '/admin/advanced_options',
                errors: [],
                openapi: new OpenApiOperation(
                    summary: 'L\'environnement de l\'application et les actions permises',
                    description: 'Le changement d\'environnement demande un APP_ENV écrit dans .env ou .env.local, ' .
                        'sans .env.local.php. Les remises à zéro demandent le mode debug, et celle des ' .
                        'données l\'environnement dev.',
                ),
                normalizationContext: ['groups' => ['admin_advanced_options:read']],
                provider: AdminAdvancedOptionsProvider::class,
            ),
        ],
    ),
]
final class AdminAdvancedOptions
{
    /**
     * Environnement Symfony courant (dev, prod)
     */
    #[ApiProperty(required: true, identifier: false)]
    #[Groups(['admin_advanced_options:read'])]
    public string $environment = 'prod';

    #[ApiProperty(required: true)]
    #[Groups(['admin_advanced_options:read'])]
    public bool $debug = false;

    /**
     * Vrai si APP_ENV peut être changé depuis le back-office
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_advanced_options:read'])]
    public bool $environmentEditable = false;

    /**
     * Vrai si reset_data est permise (mode debug, environnement dev)
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_advanced_options:read'])]
    public bool $resetDataAllowed = false;

    /**
     * Vrai si reset_database est permise (mode debug, NATHEO_INSTALLED modifiable)
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_advanced_options:read'])]
    public bool $resetDatabaseAllowed = false;

    /**
     * Nom de la base, à saisir pour confirmer une remise à zéro
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_advanced_options:read'])]
    public string $databaseName = '';
}
