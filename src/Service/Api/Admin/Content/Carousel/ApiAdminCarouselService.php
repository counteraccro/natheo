<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture et écriture des carrousels par l'API d'administration
 */

namespace App\Service\Api\Admin\Content\Carousel;

use App\Api\V2\Exception\ConflictException;
use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\Content\Carousel\Carousel;
use App\Entity\Admin\Content\Carousel\CarouselImage;
use App\Entity\Admin\Content\Carousel\CarouselImageTranslation;
use App\Entity\Admin\Content\Carousel\CarouselTranslation;
use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Content\Carousel\CarouselFormat;
use App\Repository\Admin\Content\Carousel\CarouselImageRepository;
use App\Repository\Admin\Content\Carousel\CarouselRepository;
use App\Service\Api\AppApiService;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiAdminCarouselService extends AppApiService
{
    /**
     * Nombre d'images maximal d'un carrousel
     * @var int
     */
    public const int MAX_IMAGES = 50;

    /**
     * Nombre d'images de l'aperçu d'un carrousel dans la collection
     * @var int
     */
    private const int PREVIEW_IMAGES = 3;

    /**
     * Page de la collection d'administration dans la langue de contenu (voir CarouselRepository::getAdminCollection())
     * @param AdminCollectionQuery $query
     * @return Paginator
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getCollection(AdminCollectionQuery $query): Paginator
    {
        return $this->getCarouselRepository()->getAdminCollection(
            $query,
            $this->getContentLocale(),
            $this->getDefaultLocale(),
        );
    }

    /**
     * @param int $id
     * @return Carousel|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function find(int $id): ?Carousel
    {
        return $this->getCarouselRepository()->find($id);
    }

    /**
     * Images triées d'un carrousel, médias et légendes chargés
     * @param Carousel $carousel
     * @return CarouselImage[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getImages(Carousel $carousel): array
    {
        return $this->getImageRepository()->findWithMedia($carousel);
    }

    /**
     * Premiers médias des carrousels, indexés par id de carrousel
     * @param int[] $carouselIds
     * @return array<int, Media[]>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getPreviewMedias(array $carouselIds): array
    {
        $medias = [];
        foreach ($this->getImageRepository()->findFirstImages($carouselIds, self::PREVIEW_IMAGES) as $image) {
            $medias[(int) $image->getCarousel()?->getId()][] = $image->getMedia();
        }
        return $medias;
    }

    /**
     * @param User|null $user auteur
     * @param CarouselFormat $format
     * @param array<string, string> $titles titre par langue du site
     * @param array<int, array{media: int, captions: array<string, string>}> $images dans l'ordre d'affichage
     * @param bool $disabled
     * @return Carousel
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function create(
        ?User $user,
        CarouselFormat $format,
        array $titles,
        array $images = [],
        bool $disabled = false,
    ): Carousel {
        $carousel = (new Carousel())->setUser($user)->setFormat($format)->setDisabled($disabled);
        $this->applyTitles($carousel, $titles);
        $this->applyImages($carousel, $images);
        $this->save($carousel);
        return $carousel;
    }

    /**
     * Modifie un carrousel, une valeur null ou une langue de titre absente restant inchangée
     * @param Carousel $carousel
     * @param CarouselFormat|null $format
     * @param array<string, string> $titles
     * @param array<int, array{media: int, captions: array<string, string>}>|null $images à la place des précédentes
     * @param bool|null $disabled
     * @return Carousel
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function update(
        Carousel $carousel,
        ?CarouselFormat $format = null,
        array $titles = [],
        ?array $images = null,
        ?bool $disabled = null,
    ): Carousel {
        if ($format !== null) {
            $carousel->setFormat($format);
        }
        if ($disabled !== null) {
            $carousel->setDisabled($disabled);
        }
        $this->applyTitles($carousel, $titles);
        if ($images !== null) {
            $this->applyImages($carousel, $images);
        }
        $carousel->setUpdateAt(new \DateTimeImmutable());
        $this->save($carousel);
        return $carousel;
    }

    /**
     * Nombre de pages, brouillons compris, et de FAQ qui affichent un carrousel
     * @param Carousel $carousel
     * @return array{pageCount: int, faqCount: int}
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function countUsages(Carousel $carousel): array
    {
        return $this->getCarouselRepository()->countUsages((int) $carousel->getId());
    }

    /**
     * Supprime un carrousel qu'aucune page ni FAQ n'affiche, ses images restent dans la médiathèque
     * @param Carousel $carousel
     * @return void
     * @throws ConflictException carrousel affiché par une page, un brouillon ou une FAQ
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function delete(Carousel $carousel): void
    {
        ['pageCount' => $pages, 'faqCount' => $faqs] = $this->countUsages($carousel);
        if ($pages + $faqs > 0) {
            throw new ConflictException(
                $this->getTranslator()->trans('carousel.error.used', ['pages' => $pages, 'faqs' => $faqs], 'carousel'),
            );
        }
        $this->getEntityManager()->remove($carousel);
        $this->getEntityManager()->flush();
    }

    /**
     * @param Carousel $carousel
     * @param array<string, string> $titles
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function applyTitles(Carousel $carousel, array $titles): void
    {
        foreach ($this->filterLocales($titles) as $locale => $title) {
            $translation = $carousel
                ->getCarouselTranslations()
                ->findFirst(fn($key, CarouselTranslation $item) => $item->getLocale() === $locale);
            if ($translation === null) {
                $translation = (new CarouselTranslation())->setLocale($locale);
                $carousel->addCarouselTranslation($translation);
            }
            $translation->setTitle(trim($title));
        }
    }

    /**
     * Remplace les images : un média gardé conserve sa ligne, la clé unique (carrousel, média) refusant une ligne
     * ajoutée avant la suppression de l'ancienne
     * @param Carousel $carousel
     * @param array<int, array{media: int, captions: array<string, string>}> $images
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function applyImages(Carousel $carousel, array $images): void
    {
        $existing = [];
        foreach ($carousel->getCarouselImages() as $image) {
            $existing[(int) $image->getMedia()?->getId()] = $image;
        }

        foreach (array_values($images) as $i => $data) {
            $image = $existing[$data['media']] ?? null;
            unset($existing[$data['media']]);
            if ($image === null) {
                /** @var Media $media */
                $media = $this->getEntityManager()->getReference(Media::class, $data['media']);
                $image = (new CarouselImage())->setMedia($media);
                $carousel->addCarouselImage($image);
            }
            $image->setRenderOrder($i + 1);
            $this->applyCaptions($image, $data['captions']);
        }
        foreach ($existing as $image) {
            $carousel->removeCarouselImage($image);
        }
    }

    /**
     * Remplace les légendes, une légende vide ou absente étant supprimée
     * @param CarouselImage $image
     * @param array<string, string> $captions
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function applyCaptions(CarouselImage $image, array $captions): void
    {
        $captions = array_filter(array_map(trim(...), $this->filterLocales($captions)), fn($text) => $text !== '');
        foreach ($image->getCarouselImageTranslations()->toArray() as $translation) {
            $locale = (string) $translation->getLocale();
            if (!isset($captions[$locale])) {
                $image->removeCarouselImageTranslation($translation);
                continue;
            }
            $translation->setCaption($captions[$locale]);
            unset($captions[$locale]);
        }
        foreach ($captions as $locale => $caption) {
            $image->addCarouselImageTranslation(
                (new CarouselImageTranslation())->setLocale($locale)->setCaption($caption),
            );
        }
    }

    /**
     * Valeurs des langues du site seulement
     * @param array<string, string> $values
     * @return array<string, string>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function filterLocales(array $values): array
    {
        return array_intersect_key($values, array_flip($this->getLocales()));
    }

    /**
     * @return CarouselRepository
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getCarouselRepository(): CarouselRepository
    {
        /** @var CarouselRepository $repository */
        $repository = $this->getRepository(Carousel::class);
        return $repository;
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
