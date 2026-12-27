<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Modifie un carrousel : droit de désactivation pour le statut, de modification pour tout autre champ
 */

namespace App\Api\V2\State\Processor\Admin\Content\Carousel;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\Content\Carousel\UpdateCarouselInput;
use App\Api\V2\Resource\Admin\Content\Carousel\AdminCarousel;
use App\Enum\Admin\Content\Carousel\CarouselFormat;

/**
 * @extends AbstractAdminCarouselProcessor<UpdateCarouselInput, AdminCarousel>
 */
final class UpdateAdminCarouselProcessor extends AbstractAdminCarouselProcessor
{
    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminCarousel
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminCarousel
    {
        $carousel = $this->carouselProvider->find($uriVariables);
        foreach ($this->getUpdateAttributes($data, $carousel->isDisabled()) as $attribute) {
            $this->denyUnlessGranted($attribute, $carousel);
        }
        $carousel = $this->carouselService->update(
            $carousel,
            CarouselFormat::tryFromSlug($data->format),
            $this->toTitles($data->translations),
            $data->images === null ? null : $this->toImages($data->images),
            $data->disabled,
        );
        return $this->carouselProvider->map($carousel);
    }
}
