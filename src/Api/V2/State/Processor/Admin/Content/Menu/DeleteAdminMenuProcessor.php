<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Processor de DELETE /admin/menus/{id}
 */

namespace App\Api\V2\State\Processor\Admin\Content\Menu;

use ApiPlatform\Metadata\Operation;
use App\Security\Voter\ContentVoter;

/**
 * @extends AbstractAdminMenuProcessor<mixed, null>
 */
final class DeleteAdminMenuProcessor extends AbstractAdminMenuProcessor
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
        $menu = $this->findMenu((int) ($uriVariables['id'] ?? 0));
        $this->denyUnlessGranted(ContentVoter::DELETE, $menu);
        $this->menuService->delete($menu);
        return null;
    }
}
