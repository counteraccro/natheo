<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Accès à la base de données du site à installer
 */

namespace App\Api\V2\Input\Installation;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Installation\DatabaseServer;
use Symfony\Component\Validator\Constraints as Assert;

final class InstallationDatabaseInput
{
    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => DatabaseServer::class],
        ),
    ]
    #[Assert\Choice(callback: [DatabaseServer::class, 'getSlugs'])]
    public string $server = '';

    /**
     * Nom ou adresse IPv4 du serveur
     */
    #[ApiProperty(required: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    #[Assert\Regex('/^[A-Za-z0-9._-]*$/')]
    public string $host = '';

    #[ApiProperty(required: true)]
    #[Assert\Range(min: 1, max: 65535)]
    public int $port = 0;

    #[ApiProperty(required: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    public string $user = '';

    #[Assert\Length(max: 255)]
    public string $password = '';

    /**
     * Nom de la base, créée pendant l'installation si elle n'existe pas
     */
    #[ApiProperty(required: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 63)]
    #[Assert\Regex('/^[A-Za-z0-9_-]*$/')]
    public string $name = '';
}
