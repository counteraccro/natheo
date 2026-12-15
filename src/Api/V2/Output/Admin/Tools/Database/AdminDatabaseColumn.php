<?php

declare(strict_types=1);
/**
 * Colonne d'une table de la base
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Output\Admin\Tools\Database;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Admin\Tools\DatabaseManager\DatabaseColumnKey;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminDatabaseColumn
{
    /**
     * @param string $name
     * @param string $type type SQL de la base (varchar(255), int, timestamp…)
     * @param bool $nullable
     * @param string|null $default valeur par défaut telle que la base l'écrit
     * @param string|null $key slug de DatabaseColumnKey
     */
    public function __construct(
        #[Groups(['admin_database_table:read'])] #[ApiProperty(required: true)] public string $name,
        #[Groups(['admin_database_table:read'])] #[ApiProperty(required: true)] public string $type,
        #[Groups(['admin_database_table:read'])] #[ApiProperty(required: true)] public bool $nullable,
        #[Groups(['admin_database_table:read'])] #[ApiProperty(required: true)] public ?string $default,
        #[
            Groups(['admin_database_table:read']),
            ApiProperty(
                required: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => DatabaseColumnKey::class],
            ),
        ]
        public ?string $key,
    ) {}
}
