<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider d'un carrousel de l'administration, avec ses images
 */

namespace App\Api\V2\State\Provider\Admin\Content\Carousel;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Mapper\Admin\Content\Carousel\AdminCarouselMapper;
use App\Api\V2\Mapper\Admin\Content\Media\AdminMediaMapper;
use App\Api\V2\Resource\Admin\Content\Carousel\AdminCarousel;
use App\Api\V2\Security\AdminPermissionResolver;
use App\Entity\Admin\Content\Carousel\Carousel;
use App\Entity\Admin\Content\Carousel\CarouselImage;
use App\Service\Api\Admin\Content\Carousel\ApiAdminCarouselService;
use App\Service\Api\Admin\Content\Media\ApiAdminMediaService;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminCarousel>
 */
final readonly class AdminCarouselProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminCarouselService $carouselService,
        private ApiAdminMediaService $mediaService,
        private AdminPermissionResolver $permissionResolver,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminCarousel
     * @throws NotFoundException
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminCarousel
    {
        $carousel = $this->find($uriVariables);

        // Carrousel désigné par son IRI dans un corps de requête : seule son identité sert
        if ($context['api_denormalize'] ?? false) {
            $resource = new AdminCarousel();
            $resource->id = (int) $carousel->getId();
            return $resource;
        }
        return $this->map($carousel);
    }

    /**
     * Carrousel de l'adresse, partagé avec les processors
     * @param array $uriVariables
     * @return Carousel
     * @throws NotFoundException
     */
    public function find(array $uriVariables): Carousel
    {
        return $this->carouselService->find((int) ($uriVariables['id'] ?? 0)) ??
            throw new NotFoundException($this->translator->trans('carousel.error.not_found', domain: 'carousel'));
    }

    /**
     * Ressource complète d'un carrousel, partagée avec les processors
     * @param Carousel $carousel
     * @return AdminCarousel
     */
    public function map(Carousel $carousel): AdminCarousel
    {
        $languages = [
            $this->carouselService->getLocales(),
            $this->carouselService->getContentLocale(),
            $this->carouselService->getDefaultLocale(),
        ];
        $mapper = new AdminCarouselMapper(...$languages);
        $mediaMapper = new AdminMediaMapper(...$languages);
        $images = array_map(function (CarouselImage $image) use ($mapper, $mediaMapper) {
            $media = $image->getMedia();
            return $mapper->mapImage(
                $image,
                $mediaMapper->mapEmbedded(
                    $media,
                    $this->mediaService->getUrl($media),
                    $this->mediaService->getThumbnailUrl($media),
                    $this->mediaService->getMediumUrl($media),
                ),
            );
        }, $this->carouselService->getImages($carousel));
        $usages = $this->carouselService->countUsages($carousel);
        return $mapper->map(
            $carousel,
            $images,
            $usages['pageCount'],
            $usages['faqCount'],
            $this->permissionResolver->forContent($carousel),
        );
    }
}
