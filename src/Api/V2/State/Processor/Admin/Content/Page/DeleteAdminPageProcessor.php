<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Processor de DELETE /admin/pages/{id}
 */

namespace App\Api\V2\State\Processor\Admin\Content\Page;

use ApiPlatform\Metadata\Operation;
use App\Security\Voter\ContentVoter;

/**
 * @extends AbstractAdminPageProcessor<mixed, null>
 */
final class DeleteAdminPageProcessor extends AbstractAdminPageProcessor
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
        $page = $this->findPage((int) ($uriVariables['id'] ?? 0));
        $this->denyUnlessGranted(ContentVoter::DELETE, $page);
        $this->pageService->delete($page);
        return null;
    }
}
