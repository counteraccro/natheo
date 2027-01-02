<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : soumission, retrait, validation ou refus d'une page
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
use App\Api\V2\Input\Admin\Content\Page\CreatePageValidationInput;
use App\Api\V2\Metadata\AcceptLanguageParameter;
use App\Api\V2\Metadata\LocaleParameter;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Processor\Admin\Content\Page\CreateAdminPageValidationProcessor;
use App\Enum\Admin\Module\CoreModuleId;

#[
    ApiResource(
        shortName: 'AdminPageValidation',
        extraProperties: [
            OperationSecurityMetadataFactory::MODULE => CoreModuleId::PAGE->value,
            OperationSecurityMetadataFactory::FRONT_ALLOWED => true,
        ],
        operations: [
            new Post(
                name: 'admin_page_validation_post',
                uriTemplate: '/admin/page_validations',
                status: 200,
                errors: [
                    ForbiddenException::class,
                    NotFoundException::class,
                    ConflictException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Décision sur la validation d\'une page',
                    description: 'decision : submit (soumettre, validation active), withdraw (retirer la ' .
                        'soumission), approve (valider et publier) ou refuse (refuser, reason facultatif), ces deux ' .
                        'dernières réservées aux administrateurs. Répond avec la page.',
                ),
                normalizationContext: ['groups' => AdminPage::READ_GROUPS],
                input: CreatePageValidationInput::class,
                output: AdminPage::class,
                processor: CreateAdminPageValidationProcessor::class,
                parameters: [new LocaleParameter(), new AcceptLanguageParameter()],
            ),
            new NotExposed(uriTemplate: '/admin/page_validations/{id}'),
        ],
    ),
]
final class AdminPageValidation
{
    public int $id = 0;
}
