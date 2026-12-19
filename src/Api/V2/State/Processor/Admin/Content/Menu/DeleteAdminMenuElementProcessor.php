<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Processor de DELETE /admin/menu_elements/{id} : l'élément part avec ses descendants, droit de suppression du menu
 */

namespace App\Api\V2\State\Processor\Admin\Content\Menu;

use ApiPlatform\Metadata\Operation;
use App\Security\Voter\ContentVoter;

/**
 * @extends AbstractAdminMenuElementProcessor<mixed, null>
 */
final class DeleteAdminMenuElementProcessor extends AbstractAdminMenuElementProcessor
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
        $element = $this->findElement((int) ($uriVariables['id'] ?? 0));
        $this->denyUnlessGranted(ContentVoter::DELETE, $element->getMenu());
        $this->menuService->deleteElement($element);
        return null;
    }
}
