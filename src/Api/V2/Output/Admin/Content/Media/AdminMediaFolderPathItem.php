<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Dossier du chemin d'un élément de la médiathèque, de la racine au dossier qui le contient
 */

namespace App\Api\V2\Output\Admin\Content\Media;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminMediaFolderPathItem
{
    /**
     * Groupe de sérialisation à ajouter aux groupes de la ressource qui expose un chemin de dossiers
     * @var string
     */
    public const string GROUP = 'admin:media_folder_path';

    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public int $id,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $name,
    ) {}
}
