<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Image d'un carrousel, à sa place dans la liste
 */

namespace App\Api\V2\Output\Admin\Content\Carousel;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Resource\Admin\Content\Media\AdminMedia;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminCarouselImage
{
    /**
     * Groupe de sérialisation à ajouter à la ressource qui expose ces images
     * @var string
     */
    public const string GROUP = 'admin:carousel_image';

    /**
     * @param AdminMedia $media
     * @param AdminCarouselCaption[] $translations légende de chaque langue du site, dans l'ordre des langues
     */
    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public AdminMedia $media,
        #[Groups([self::GROUP])] #[ApiProperty(required: true, genId: false)] public array $translations,
    ) {}
}
