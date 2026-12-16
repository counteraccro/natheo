<?php

declare(strict_types=1);
/**
 * Nathéo et Symfony : versions, environnement et adresse du site
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Output\Admin\System\Information;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminInformationNatheo
{
    /**
     * @param string $version
     * @param string $symfonyVersion
     * @param string $environment environnement Symfony (dev, prod)
     * @param bool $debug
     * @param string $siteUrl adresse du site, schéma et hôte de la requête
     */
    public function __construct(
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public string $version,
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public string $symfonyVersion,
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public string $environment,
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public bool $debug,
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public string $siteUrl,
    ) {}
}
