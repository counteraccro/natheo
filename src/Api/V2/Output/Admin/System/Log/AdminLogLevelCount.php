<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Nombre de lignes d'un fichier de log par groupe de niveaux
 */

namespace App\Api\V2\Output\Admin\System\Log;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminLogLevelCount
{
    /**
     * Groupe de sérialisation à ajouter aux groupes de la ressource qui expose les compteurs
     * @var string
     */
    public const string GROUP = 'admin_log:level_count';

    /**
     * @param int $error urgences, alertes, critiques et erreurs
     * @param int $warning
     * @param int $info notices et infos
     * @param int $debug
     */
    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public int $error,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public int $warning,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public int $info,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public int $debug,
    ) {}
}
