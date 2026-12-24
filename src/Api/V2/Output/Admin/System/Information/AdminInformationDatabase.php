<?php

declare(strict_types=1);
/**
 * Base de données de la connexion Doctrine, sans l'utilisateur ni le mot de passe
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Output\Admin\System\Information;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Admin\System\Information\DatabasePlatform;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminInformationDatabase
{
    /**
     * @param string $platform slug de DatabasePlatform
     * @param string $serverVersion version donnée par le serveur de base de données
     * @param string|null $host null pour une connexion par socket
     * @param int|null $port
     * @param string $name
     * @param int $tableCount
     * @param int $rowCount lignes de toutes les tables, estimées par la base au-delà de 100 000 par table
     * @param int $size taille des tables et de leurs index en octets
     */
    public function __construct(
        #[
            Groups(['admin_system_information:read']),
            ApiProperty(
                required: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => DatabasePlatform::class],
            ),
        ]
        public string $platform,
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public string $serverVersion,
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public ?string $host,
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public ?int $port,
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public string $name,
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public int $tableCount,
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public int $rowCount,
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public int $size,
    ) {}
}
