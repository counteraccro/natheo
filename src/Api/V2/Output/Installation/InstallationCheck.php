<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Vérification du serveur avant l'installation, textes dans la langue de la requête
 */

namespace App\Api\V2\Output\Installation;

use ApiPlatform\Metadata\ApiProperty;

final readonly class InstallationCheck
{
    /**
     * @param string $name php, extensions, database_servers, folders, media ou configuration
     * @param bool $valid
     * @param string $title ce qui a été trouvé, ou le problème
     * @param string $detail précision, ou correction à faire
     */
    public function __construct(
        #[ApiProperty(required: true)] public string $name,
        #[ApiProperty(required: true)] public bool $valid,
        #[ApiProperty(required: true)] public string $title,
        #[ApiProperty(required: true)] public string $detail,
    ) {}
}
