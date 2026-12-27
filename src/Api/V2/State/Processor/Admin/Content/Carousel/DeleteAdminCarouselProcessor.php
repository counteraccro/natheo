<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Supprime un carrousel
 */

namespace App\Api\V2\State\Processor\Admin\Content\Carousel;

use ApiPlatform\Metadata\Operation;
use App\Security\Voter\ContentVoter;

/**
 * @extends AbstractAdminCarouselProcessor<mixed, null>
 */
final class DeleteAdminCarouselProcessor extends AbstractAdminCarouselProcessor
{
    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return null
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): null
    {
        $carousel = $this->carouselProvider->find($uriVariables);
        $this->denyUnlessGranted(ContentVoter::DELETE, $carousel);
        $this->carouselService->delete($carousel);
        return null;
    }
}
