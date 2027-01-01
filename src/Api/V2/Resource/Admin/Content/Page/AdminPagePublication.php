<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : publication d'une page
 */

namespace App\Api\V2\Resource\Admin\Content\Page;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\ConflictException;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Input\Admin\Content\Page\CreatePagePublicationInput;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\LocaleParameter;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Processor\Admin\Content\Page\CreateAdminPagePublicationProcessor;
use App\Enum\Admin\Module\CoreModuleId;

#[
    ApiResource(
        shortName: 'AdminPagePublication',
        extraProperties: [
            OperationSecurityMetadataFactory::MODULE => CoreModuleId::PAGE->value,
            OperationSecurityMetadataFactory::FRONT_ALLOWED => true,
        ],
        operations: [
            new Post(
                name: 'admin_page_publication_post',
                uriTemplate: '/admin/page_publications',
                status: 200,
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    ConflictException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Publie une page',
                    description: 'Une page jamais publiée passe en ligne, une page publiée reçoit le contenu de son ' .
                        'brouillon. Refusé à un contributeur quand la validation des pages est active (409) ; une ' .
                        'soumission en cours est validée. Répond avec la page.',
                ),
                normalizationContext: ['groups' => AdminPage::READ_GROUPS],
                input: CreatePagePublicationInput::class,
                output: AdminPage::class,
                processor: CreateAdminPagePublicationProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new NotExposed(uriTemplate: '/admin/page_publications/{id}'),
        ],
    ),
]
final class AdminPagePublication
{
    public int $id = 0;
}
