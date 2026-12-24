<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Supprime définitivement un média mis à la corbeille et qui n'est plus utilisé
 */

namespace App\Api\V2\State\Processor\Admin\Content\Media;

use ApiPlatform\Metadata\Operation;
use App\Security\Voter\ContentVoter;

/**
 * @extends AbstractAdminMediaProcessor<mixed, null>
 */
final class DeleteAdminMediaProcessor extends AbstractAdminMediaProcessor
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
        $media = $this->mediaProvider->find($uriVariables);
        $this->denyUnlessGranted(ContentVoter::DELETE, $media);
        $this->mediaService->delete($media);
        return null;
    }
}
