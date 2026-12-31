<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : rendu d'une page en cours d'édition, au format de l'API publique
 */

namespace App\Api\V2\Resource\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Filter\Admin\IdentifierFilter;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\LocaleParameter;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Provider\Admin\Content\Page\AdminPagePreviewProvider;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminPagePreview',
        extraProperties: [
            OperationSecurityMetadataFactory::MODULE => CoreModuleId::PAGE->value,
            OperationSecurityMetadataFactory::FRONT_ALLOWED => true,
        ],
        normalizationContext: ['groups' => ['admin_page_preview:read']],
        operations: [
            new Get(
                name: 'admin_page_preview_get',
                uriTemplate: '/admin/page_previews/{id}',
                requirements: ['id' => '\d+'],
                errors: [ForbiddenException::class, NotFoundException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Le rendu d\'une page en cours d\'édition',
                    description: 'La page et ses blocs dans la langue de contenu, au format de GET /pages/{id} et de ' .
                        'GET /page_contents/{id}. Le brouillon est montré s\'il existe, la page enregistrée sinon, ou ' .
                        'la sauvegarde automatique demandée par revision. Un bloc pas encore enregistré a un ' .
                        'identifiant négatif ; un texte vide est gardé, un autre bloc sans contenu à afficher est absent.',
                ),
                provider: AdminPagePreviewProvider::class,
                parameters: [
                    'revision' => new QueryParameter(
                        filter: IdentifierFilter::class,
                        property: 'revision',
                        description: 'Identifiant d\'une sauvegarde automatique de la page',
                    ),
                    new LocaleParameter(),
                    new AcceptLanguageParameter(),
                ],
            ),
        ],
    ),
]
final class AdminPagePreview
{
    /**
     * Identifiant de la page
     */
    #[ApiProperty(required: true, identifier: true)]
    #[Groups(['admin_page_preview:read'])]
    public int $id = 0;

    /**
     * Page au format de GET /pages/{id}
     * @var array<string, mixed>
     */
    #[ApiProperty(required: true, schema: ['type' => 'object', 'additionalProperties' => true])]
    #[Groups(['admin_page_preview:read'])]
    public array $page = [];

    /**
     * Blocs au format de GET /page_contents/{id}, dans l'ordre des emplacements
     * @var list<array<string, mixed>>
     */
    #[
        ApiProperty(
            required: true,
            schema: ['type' => 'array', 'items' => ['type' => 'object', 'additionalProperties' => true]],
        ),
    ]
    #[Groups(['admin_page_preview:read'])]
    public array $contents = [];
}
