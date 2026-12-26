<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Jeu de données des carrousels
 */

namespace App\Tests\Helper\Fixtures\Content;

use App\Entity\Admin\Content\Carousel\Carousel;
use App\Entity\Admin\Content\Carousel\CarouselImage;
use App\Entity\Admin\Content\Carousel\CarouselImageTranslation;
use App\Entity\Admin\Content\Carousel\CarouselTranslation;
use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Content\Carousel\CarouselFormat;

trait CarouselFixturesTrait
{
    /**
     * Carrousel actif « <title> » en français et « <title> en|es » ailleurs
     * @param User|null $user contributeur créé si null
     * @param string $title
     * @param Media[] $medias images dans l'ordre d'affichage
     * @param array $customData
     * @return Carousel
     */
    public function createCarousel(
        ?User $user = null,
        string $title = 'Carrousel',
        array $medias = [],
        array $customData = [],
    ): Carousel {
        /** @var Carousel $carousel */
        $carousel = $this->initEntity(Carousel::class, [
            'user' => $user ?? $this->createUserContributeur(),
            'format' => CarouselFormat::FULL_WIDTH,
            ...$customData,
        ]);
        foreach (['fr' => $title, 'en' => $title . ' en', 'es' => $title . ' es'] as $locale => $text) {
            $carousel->addCarouselTranslation((new CarouselTranslation())->setLocale($locale)->setTitle($text));
        }
        foreach (array_values($medias) as $i => $media) {
            $carousel->addCarouselImage((new CarouselImage())->setMedia($media)->setRenderOrder($i + 1));
        }
        $this->persistAndFlush($carousel);
        return $carousel;
    }

    /**
     * Ajoute une légende à une image de carrousel
     * @param CarouselImage $image
     * @param string $caption
     * @param string $locale
     * @return void
     */
    public function createCarouselCaption(CarouselImage $image, string $caption, string $locale = 'fr'): void
    {
        $image->addCarouselImageTranslation((new CarouselImageTranslation())->setLocale($locale)->setCaption($caption));
        $this->persistAndFlush($image);
    }
}
