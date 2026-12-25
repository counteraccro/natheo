<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture des carrousels affichés par le site
 */

namespace App\Service\Api\Content;

use App\Entity\Admin\Content\Carousel\Carousel;
use App\Entity\Admin\Content\Carousel\CarouselImage;
use App\Enum\Admin\Content\Carousel\CarouselFormat;
use App\Repository\Admin\Content\Carousel\CarouselImageRepository;
use App\Repository\Admin\Content\Carousel\CarouselRepository;
use App\Service\Api\AppApiService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiCarouselService extends AppApiService
{
    /**
     * Indique si un carrousel est actif et garde une image hors corbeille
     * @param int $id
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function isVisible(int $id): bool
    {
        return $this->getImageRepository()->hasVisibleImage($id);
    }

    /**
     * Titre, format et images d'un carrousel dans une langue, null s'il est inconnu, désactivé ou sans image visible
     * @param int $id
     * @param string $locale
     * @return array{title: string, format: CarouselFormat, images: list<array{url: string, mediumUrl: ?string,
     *   thumbnailUrl: ?string, width: ?int, height: ?int, alt: string, caption: ?string}>}|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getVisible(int $id, string $locale): ?array
    {
        $defaultLocale = $this->getDefaultLocale();
        /** @var CarouselRepository $repository */
        $repository = $this->getRepository(Carousel::class);
        $carousel = $repository->findActive($id, $locale, $defaultLocale);
        if ($carousel === null) {
            return null;
        }
        $rows = $this->getImageRepository()->findVisibleImages($id, $locale, $defaultLocale);
        if ($rows === []) {
            return null;
        }

        $urlBuilder = $this->getMediaUrlBuilder();
        return [
            'title' => (string) $carousel['title'],
            'format' => $carousel['format'],
            'images' => array_map(
                fn(array $row) => [
                    'url' => $urlBuilder->url($row['path']),
                    'mediumUrl' => $row['hasMedium'] ? $urlBuilder->mediumUrl($row['path']) : null,
                    'thumbnailUrl' => $row['hasThumbnail'] ? $urlBuilder->thumbnailUrl($row['path']) : null,
                    'width' => $row['width'],
                    'height' => $row['height'],
                    'alt' => (string) $row['alt'],
                    'caption' => $row['caption'] ?: null,
                ],
                $rows,
            ),
        ];
    }

    /**
     * @return CarouselImageRepository
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getImageRepository(): CarouselImageRepository
    {
        /** @var CarouselImageRepository $repository */
        $repository = $this->getRepository(CarouselImage::class);
        return $repository;
    }
}
