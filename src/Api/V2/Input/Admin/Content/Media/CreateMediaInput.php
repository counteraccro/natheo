<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Données d'envoi d'un média, en multipart/form-data
 */

namespace App\Api\V2\Input\Admin\Content\Media;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Resource\Admin\Content\Media\AdminMediaFolder;
use App\Api\V2\Validator\Admin\Content\Media\ValidMediaInput;
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[ValidMediaInput]
final class CreateMediaInput
{
    /**
     * Fichier envoyé
     */
    #[ApiProperty(required: true, openapiContext: ['type' => 'string', 'format' => 'binary'])]
    public ?UploadedFile $file = null;

    /**
     * Dossier par son IRI (/api/v2/admin/media_folders/{id}), racine si absent
     */
    public ?AdminMediaFolder $folder = null;

    /**
     * Titre dans la langue par défaut du site, nom du fichier si absent
     */
    public ?string $title = null;

    /**
     * true : ajoute le fichier même si un média identique existe hors de la corbeille
     */
    #[ApiProperty(openapiContext: ['type' => 'string', 'enum' => ['true', 'false']])]
    public ?string $allowDuplicate = null;

    /**
     * Largeur d'une vidéo en pixels, lue par le navigateur
     */
    #[ApiProperty(openapiContext: ['type' => 'string', 'pattern' => '^\\d+$'])]
    public ?string $width = null;

    /**
     * Hauteur d'une vidéo en pixels, lue par le navigateur
     */
    #[ApiProperty(openapiContext: ['type' => 'string', 'pattern' => '^\\d+$'])]
    public ?string $height = null;

    /**
     * Durée d'une vidéo en secondes, lue par le navigateur
     */
    #[ApiProperty(openapiContext: ['type' => 'string', 'pattern' => '^\\d+$'])]
    public ?string $duration = null;

    /**
     * Couverture d'une vidéo, tirée de la vidéo par le navigateur
     */
    #[ApiProperty(openapiContext: ['type' => 'string', 'format' => 'binary'])]
    public ?UploadedFile $cover = null;

    /**
     * @return bool
     */
    public function isDuplicateAllowed(): bool
    {
        return $this->allowDuplicate === 'true';
    }

    /**
     * Valeur entière d'un champ du formulaire, null si absente ou non numérique
     * @param string|null $value
     * @return int|null
     */
    public static function toInt(?string $value): ?int
    {
        return $value !== null && ctype_digit($value) ? (int) $value : null;
    }
}
