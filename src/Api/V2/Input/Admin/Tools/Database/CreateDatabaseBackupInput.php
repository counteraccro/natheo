<?php

declare(strict_types=1);
/**
 * Entrée d'une nouvelle sauvegarde de la base
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Input\Admin\Tools\Database;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Validator\Admin\Tools\Database\ValidDatabaseBackupInput;
use App\Enum\Admin\Tools\DatabaseManager\DatabaseBackupContent;
use Symfony\Component\Validator\Constraints as Assert;

#[ValidDatabaseBackupInput]
final class CreateDatabaseBackupInput
{
    /**
     * Tables à sauvegarder, toutes si la liste est vide
     * @var string[]
     */
    #[Assert\All([new Assert\Type('string')])]
    public array $tables = [];

    #[ApiProperty(extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => DatabaseBackupContent::class])]
    #[Assert\NotBlank]
    #[Assert\Choice(callback: [DatabaseBackupContent::class, 'getSlugs'])]
    public ?string $content = 'all';

    /**
     * Nom du fichier sans extension (lettres, chiffres, tirets, soulignés), daté s'il est vide
     */
    public ?string $name = null;
}
