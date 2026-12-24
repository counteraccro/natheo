<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource API v2 d'administration : envoi de test d'un email à l'utilisateur de la session
 */

namespace App\Api\V2\Resource\Admin\System\Mail;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Exception\BadGatewayException;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Input\Admin\System\Mail\CreateMailTestInput;
use App\Api\V2\Metadata\OperationSecurityMetadataFactory;
use App\Api\V2\State\Processor\Admin\System\Mail\CreateAdminMailTestProcessor;
use App\Enum\Admin\Module\CoreModuleId;

#[
    ApiResource(
        shortName: 'AdminMailTest',
        extraProperties: [OperationSecurityMetadataFactory::MODULE => CoreModuleId::MAIL->value],
        operations: [
            new Post(
                name: 'admin_mail_test_post',
                uriTemplate: '/admin/mail_tests',
                status: 202,
                errors: [
                    BadGatewayException::class,
                    ForbiddenException::class,
                    NotFoundException::class,
                    ValidationException::class,
                ],
                openapi: new OpenApiOperation(
                    summary: 'Envoie un email de test à l\'utilisateur de la session',
                    description: 'Les mots-clés prennent les valeurs du compte de la session. Un objet ou un ' .
                        'texte fourni, non enregistré, remplace celui de l\'email. 502 quand le transport refuse ' .
                        'l\'envoi.',
                ),
                input: CreateMailTestInput::class,
                output: false,
                processor: CreateAdminMailTestProcessor::class,
            ),
            new NotExposed(uriTemplate: '/admin/mail_tests/{id}'),
        ],
    ),
]
final class AdminMailTest
{
    #[ApiProperty(identifier: true)]
    public int $id = 0;
}
