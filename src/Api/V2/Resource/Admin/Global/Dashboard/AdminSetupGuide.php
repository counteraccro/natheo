<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : guide de configuration du tableau de bord de l'utilisateur de la session
 */

namespace App\Api\V2\Resource\Admin\Global\Dashboard;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Input\Admin\Global\Dashboard\UpdateSetupGuideInput;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\Output\Admin\Global\Dashboard\AdminSetupCheck;
use App\Api\V2\State\Processor\Admin\Global\Dashboard\UpdateAdminSetupGuideProcessor;
use App\Api\V2\State\Provider\Admin\Global\Dashboard\AdminSetupGuideProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminSetupGuide',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::DASHBOARD->value],
        normalizationContext: ['groups' => ['admin_setup_guide:read']],
        provider: AdminSetupGuideProvider::class,
        operations: [
            new Get(
                name: 'admin_setup_guide_get',
                uriTemplate: '/admin/setup_guide',
                errors: [ForbiddenException::class],
                openapi: new OpenApiOperation(
                    summary: 'Le guide de configuration',
                    description: 'Options du site encore à leur valeur d\'installation et tokens d\'API de test. ' .
                        '403 si l\'utilisateur ne voit pas les modules des options système et des tokens d\'API.',
                ),
            ),
            new Patch(
                name: 'admin_setup_guide_patch',
                uriTemplate: '/admin/setup_guide',
                errors: [ForbiddenException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Masque ou réaffiche le guide de configuration',
                    description: 'Le choix vaut pour l\'utilisateur de la session.',
                ),
                input: UpdateSetupGuideInput::class,
                processor: UpdateAdminSetupGuideProcessor::class,
            ),
        ],
    ),
]
final class AdminSetupGuide
{
    /**
     * Masqué par l'utilisateur
     */
    #[ApiProperty(required: true, identifier: false)]
    #[Groups(['admin_setup_guide:read'])]
    public bool $dismissed = false;

    /**
     * Toutes les vérifications réussies
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_setup_guide:read'])]
    public bool $complete = false;

    /**
     * @var AdminSetupCheck[]
     */
    #[ApiProperty(required: true, genId: false)]
    #[Groups(['admin_setup_guide:read'])]
    public array $checks = [];
}
