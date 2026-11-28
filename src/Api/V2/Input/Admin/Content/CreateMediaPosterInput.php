<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Nouvelle couverture d'une vidéo, en multipart/form-data
 */

namespace App\Api\V2\Input\Admin\Content;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Resource\Admin\Content\AdminMedia;
use App\Api\V2\Validator\Admin\Content\ValidMediaInput;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;

#[ValidMediaInput]
final class CreateMediaPosterInput
{
    /**
     * Vidéo par son IRI (/api/v2/admin/medias/{id})
     */
    #[ApiProperty(required: true)]
    #[Assert\NotNull]
    public ?AdminMedia $media = null;

    /**
     * Image de couverture, JPEG, PNG ou WebP
     */
    #[ApiProperty(required: true, openapiContext: ['type' => 'string', 'format' => 'binary'])]
    public ?UploadedFile $cover = null;
}
