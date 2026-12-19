<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Processor de DELETE /admin/page_drafts/{id}
 */

namespace App\Api\V2\State\Processor\Admin\Content\Page;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Exception\NotFoundException;
use App\Security\Voter\ContentVoter;
use App\Service\Api\Admin\Content\Page\ApiAdminPageDraftService;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * @extends AbstractAdminPageProcessor<mixed, null>
 */
final class DeleteAdminPageDraftProcessor extends AbstractAdminPageProcessor
{
    private ApiAdminPageDraftService $draftService;

    /**
     * @param ApiAdminPageDraftService $draftService
     * @return void
     */
    #[Required]
    public function setDraftService(ApiAdminPageDraftService $draftService): void
    {
        $this->draftService = $draftService;
    }

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return null
     * @throws NotFoundException
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): null
    {
        $page = $this->findPage((int) ($uriVariables['id'] ?? 0));
        $this->denyUnlessGranted(ContentVoter::EDIT, $page);
        $draft = $this->draftService->find($page) ?? throw new NotFoundException();
        $this->draftService->discard($page, $draft);
        return null;
    }
}
