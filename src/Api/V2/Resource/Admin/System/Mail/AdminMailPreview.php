<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : email rendu dans son gabarit, sans envoi
 */

namespace App\Api\V2\Resource\Admin\System\Mail;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Input\Admin\System\Mail\CreateMailTestInput;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Processor\Admin\System\Mail\CreateAdminMailPreviewProcessor;
use App\Enum\Admin\Module\CoreModuleId;
use Symfony\Component\Serializer\Attribute\Groups;

#[
    ApiResource(
        shortName: 'AdminMailPreview',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::MAIL->value],
        operations: [
            new Post(
                name: 'admin_mail_preview_post',
                uriTemplate: '/admin/mail_previews',
                status: 200,
                errors: [ForbiddenException::class, NotFoundException::class, ValidationException::class],
                openapi: new OpenApiOperation(
                    summary: 'Rend un email dans son gabarit, sans l\'envoyer',
                    description: 'Mêmes données que l\'envoi de test. Le HTML est à afficher dans une iframe ' .
                        'sandbox sans script.',
                ),
                normalizationContext: ['groups' => ['admin_mail_preview:read']],
                input: CreateMailTestInput::class,
                processor: CreateAdminMailPreviewProcessor::class,
            ),
            new NotExposed(uriTemplate: '/admin/mail_previews/{id}'),
        ],
    ),
]
final class AdminMailPreview
{
    #[ApiProperty(identifier: true)]
    public int $id = 0;

    /**
     * Objet de l'email
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_mail_preview:read'])]
    public string $subject = '';

    /**
     * Document HTML complet de l'email
     */
    #[ApiProperty(required: true)]
    #[Groups(['admin_mail_preview:read'])]
    public string $html = '';
}
