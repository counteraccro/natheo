<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : nouvelle demande de consentement aux scripts du site public
 */

namespace App\Api\V2\Resource\Admin\System\SystemOption;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Processor\Admin\System\SystemOption\CreateAdminConsentResetProcessor;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminConsentReset',
        extraProperties: [
            OperationSecurityMetadataFactory::MODULE => CoreModuleId::OPTION_SYSTEM->value,
            OperationSecurityMetadataFactory::LOCKED => true,
        ],
        normalizationContext: ['groups' => ['admin_consent_reset:read']],
        operations: [
            new Post(
                name: 'admin_consent_reset_post',
                uriTemplate: '/admin/consent_resets',
                status: 201,
                errors: [ForbiddenException::class],
                openapi: new OpenApiOperation(
                    summary: 'Redemande le consentement aux visiteurs du site',
                    description: 'Corps vide. Le bandeau de consentement réapparaît pour chaque visiteur, y compris ' .
                        'ceux qui avaient déjà répondu. Répond avec la date enregistrée dans l\'option consent_reset_at.',
                ),
                input: false,
                processor: CreateAdminConsentResetProcessor::class,
            ),
            new NotExposed(uriTemplate: '/admin/consent_resets/{id}'),
        ],
    ),
]
final class AdminConsentReset
{
    #[ApiProperty(identifier: true)]
    public int $id = 0;

    /**
     * Date de la demande, ISO 8601
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_consent_reset:read'])]
    public ?\DateTimeImmutable $resetAt = null;
}
