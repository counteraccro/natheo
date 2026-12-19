<?php

declare(strict_types=1);
/**
 * Sortie API v2 : commande à lancer sur le serveur, avec son rôle et le moment où la lancer
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Output\Admin\System\Information;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Admin\System\Information\NatheoCommandUsage;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminInformationCommand
{
    /**
     * @param string $name ligne à passer à php bin/console
     * @param string $description rôle de la commande, dans la langue de l'interface
     * @param string $usage slug de NatheoCommandUsage
     */
    public function __construct(
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public string $name,
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public string $description,
        #[Groups(['admin_system_information:read'])] #[
            ApiProperty(
                required: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => NatheoCommandUsage::class],
            ),
        ]
        public string $usage,
    ) {}
}
