<?php

declare(strict_types=1);
/**
 * PHP : version, limites et extensions chargées
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Output\Admin\System\Information;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminInformationPhp
{
    /**
     * @param string $version
     * @param int|null $memoryLimit mémoire d'une requête en octets, null quand illimitée
     * @param int|null $uploadMaxFilesize taille d'un fichier envoyé en octets, null quand illimitée
     * @param int|null $postMaxSize taille d'une requête en octets, null quand illimitée
     * @param int|null $uploadLimit plus grand fichier accepté en octets, la plus petite des deux limites précédentes
     * @param int|null $maxExecutionTime durée d'exécution en secondes, null quand illimitée
     * @param string[] $extensions noms donnés par PHP, triés sans tenir compte de la casse
     */
    public function __construct(
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public string $version,
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public ?int $memoryLimit,
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public ?int $uploadMaxFilesize,
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public ?int $postMaxSize,
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public ?int $uploadLimit,
        #[Groups(['admin_system_information:read'])] #[ApiProperty(required: true)] public ?int $maxExecutionTime,
        #[
            Groups(['admin_system_information:read']),
            ApiProperty(required: true, schema: ['type' => 'array', 'items' => ['type' => 'string']]),
        ]
        public array $extensions,
    ) {}
}
