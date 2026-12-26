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
     * Carrousel affiché par le site dans une langue, null s'il est inconnu, désactivé ou sans image visible
     * @param int $id
     * @param string $locale
     * @return array{id: int, title: string, format: CarouselFormat, images: list<array<string, mixed>>}|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getVisible(int $id, string $locale): ?array
    {
        return $this->getVisibleByIds([$id], $locale)[$id] ?? null;
    }

    /**
     * Titre, format et images des carrousels $ids dans une langue, lus en deux requêtes et indexés par id dans l'ordre
     * de $ids ; un carrousel inconnu, désactivé ou sans image visible est absent
     * @param int[] $ids
     * @param string $locale
     * @return array<int, array{id: int, title: string, format: CarouselFormat, images: list<array{url: string,
     *   mediumUrl: ?string, thumbnailUrl: ?string, width: ?int, height: ?int, alt: string, caption: ?string}>}>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getVisibleByIds(array $ids, string $locale): array
    {
        if ($ids === []) {
            return [];
        }
        $defaultLocale = $this->getDefaultLocale();
        /** @var CarouselRepository $repository */
        $repository = $this->getRepository(Carousel::class);
        $active = $repository->findActiveByIds($ids, $locale, $defaultLocale);
        if ($active === []) {
            return [];
        }

        $urlBuilder = $this->getMediaUrlBuilder();
        $images = [];
        foreach ($this->getImageRepository()->findVisibleImages(array_keys($active), $locale, $defaultLocale) as $row) {
            $images[(int) $row['carouselId']][] = [
                'url' => $urlBuilder->url($row['path']),
                'mediumUrl' => $row['hasMedium'] ? $urlBuilder->mediumUrl($row['path']) : null,
                'thumbnailUrl' => $row['hasThumbnail'] ? $urlBuilder->thumbnailUrl($row['path']) : null,
                'width' => $row['width'],
                'height' => $row['height'],
                'alt' => (string) $row['alt'],
                'caption' => $row['caption'] ?: null,
            ];
        }

        $carousels = [];
        foreach ($ids as $id) {
            if (isset($active[$id], $images[$id])) {
                $carousels[$id] = [
                    'id' => $id,
                    'title' => (string) $active[$id]['title'],
                    'format' => $active[$id]['format'],
                    'images' => $images[$id],
                ];
            }
        }
        return $carousels;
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
