<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Sortie API v2 : compteurs d'un domaine de traduction dans une langue
 */

namespace App\Api\V2\Output\Admin\System\Translation;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminTranslationLocaleStatistic
{
    /**
     * Groupe de sérialisation à ajouter aux groupes de la ressource qui expose les compteurs
     * @var string
     */
    public const string GROUP = 'admin_translation:statistic';

    /**
     * @param string $locale
     * @param int $total clés du domaine
     * @param int $untranslated clés sans valeur dans la langue
     * @param int $overridden clés modifiées
     * @param int $orphan modifications de clés qui n'existent plus
     */
    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $locale,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public int $total,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public int $untranslated,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public int $overridden,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public int $orphan,
    ) {}
}
