<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Vérification du guide de configuration : résultat et tokens d'installation encore présents
 */

namespace App\Api\V2\Output\Admin\Global\Dashboard;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Admin\Global\Dashboard\SetupCheck;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminSetupCheck
{
    /**
     * @param string $id slug de SetupCheck
     * @param bool $ok
     * @param string[] $tokens noms des tokens d'installation encore présents (vérification api_token)
     * @param bool $editable l'utilisateur peut faire ce réglage
     */
    public function __construct(
        #[
            Groups(['admin_setup_guide:read']),
            ApiProperty(
                required: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => SetupCheck::class],
            ),
        ]
        public string $id,
        #[Groups(['admin_setup_guide:read'])] #[ApiProperty(required: true)] public bool $ok,
        #[Groups(['admin_setup_guide:read'])] #[ApiProperty(required: true)] public array $tokens,
        #[Groups(['admin_setup_guide:read'])] #[ApiProperty(required: true)] public bool $editable,
    ) {}
}
