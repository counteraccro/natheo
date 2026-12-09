<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fichier du nouvel avatar de l'utilisateur
 */

namespace App\Api\V2\Input\Admin\System\Account;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Validator\Admin\System\Account\ValidAccountInput;
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[ValidAccountInput]
final class CreateAccountAvatarInput
{
    /**
     * Image GIF, JPG ou PNG de 1 Mo au plus
     */
    #[ApiProperty(required: true, openapiContext: ['type' => 'string', 'format' => 'binary'])]
    public ?UploadedFile $file = null;
}
