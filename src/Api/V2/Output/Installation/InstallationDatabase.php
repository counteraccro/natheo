<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Résultat du test des accès à la base
 */

namespace App\Api\V2\Output\Installation;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Installation\DatabaseStatus;

final readonly class InstallationDatabase
{
    /**
     * @param bool $usable vrai si l'installation peut continuer avec ces accès
     * @param string $status slug de DatabaseStatus
     * @param string|null $server système et version du serveur (MariaDB 10.11.2), null sans connexion
     * @param string $message texte affiché, dans la langue de la requête
     */
    public function __construct(
        #[ApiProperty(required: true)] public bool $usable,
        #[
            ApiProperty(
                required: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => DatabaseStatus::class],
            ),
        ]
        public string $status,
        #[ApiProperty(required: true)] public ?string $server,
        #[ApiProperty(required: true)] public string $message,
    ) {}
}
