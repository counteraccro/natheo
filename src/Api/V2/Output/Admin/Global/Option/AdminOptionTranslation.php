<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Texte d'une option traduisible dans une langue
 */

namespace App\Api\V2\Output\Admin\Global\Option;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminOptionTranslation
{
    /**
     * Groupe de sérialisation à ajouter aux groupes de la ressource qui expose ses textes
     * @var string
     */
    public const string GROUP = 'admin:option_translation';

    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $locale,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $value,
    ) {}
}
