<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Supprime définitivement un dossier mis à la corbeille, avec ce qui a été jeté avec lui
 */

namespace App\Api\V2\State\Processor\Admin\Content\Media;

use ApiPlatform\Metadata\Operation;
use App\Security\Voter\ContentVoter;

/**
 * @extends AbstractAdminMediaFolderProcessor<mixed, null>
 */
final class DeleteAdminMediaFolderProcessor extends AbstractAdminMediaFolderProcessor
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
        $folder = $this->folderProvider->find($uriVariables);
        $this->denyUnlessGrantedOnSubtree(ContentVoter::DELETE, $folder);
        $this->folderService->delete($folder);
        return null;
    }
}
