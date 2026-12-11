<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Titre et texte alternatif d'un média dans une langue
 */

namespace App\Api\V2\Output\Admin\Content\Media;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminMediaTranslation
{
    /**
     * Groupe de sérialisation à ajouter aux groupes de la ressource qui expose les traductions d'un média
     * @var string
     */
    public const string GROUP = 'admin:media_translation';

    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $locale,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public ?string $title,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public ?string $alt,
    ) {}
}
