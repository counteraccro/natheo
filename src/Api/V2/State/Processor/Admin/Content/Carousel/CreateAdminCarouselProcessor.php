<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Crée un carrousel, l'utilisateur de la session en étant l'auteur
 */

namespace App\Api\V2\State\Processor\Admin\Content\Carousel;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\Content\Carousel\CreateCarouselInput;
use App\Api\V2\Resource\Admin\Content\Carousel\AdminCarousel;
use App\Api\V2\Security\CurrentUserResolver;
use App\Enum\Admin\Content\Carousel\CarouselFormat;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * @extends AbstractAdminCarouselProcessor<CreateCarouselInput, AdminCarousel>
 */
final class CreateAdminCarouselProcessor extends AbstractAdminCarouselProcessor
{
    private CurrentUserResolver $currentUserResolver;

    /**
     * @param CurrentUserResolver $currentUserResolver
     * @return void
     */
    #[Required]
    public function setCurrentUserResolver(CurrentUserResolver $currentUserResolver): void
    {
        $this->currentUserResolver = $currentUserResolver;
    }

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminCarousel
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminCarousel
    {
        $carousel = $this->carouselService->create(
            $this->currentUserResolver->getUser(),
            CarouselFormat::tryFromSlug($data->format) ?? CarouselFormat::FULL_WIDTH,
            $this->toTitles($data->translations),
            $this->toImages($data->images),
            $data->disabled,
        );
        return $this->carouselProvider->map($carousel);
    }
}
