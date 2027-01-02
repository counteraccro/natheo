<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Processor de PUT /admin/page_drafts/{id}
 */

namespace App\Api\V2\State\Processor\Admin\Content\Page;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\Content\Page\PutPageDraftInput;
use App\Api\V2\Resource\Admin\Content\Page\AdminPageDraft;
use App\Api\V2\Security\CurrentUserResolver;
use App\Api\V2\Security\SitePageEditingGuard;
use App\Api\V2\State\Provider\Admin\Content\Page\AdminPageDraftProvider;
use App\Enum\Admin\System\ActionLog\ActionLogAction;
use App\Formatter\Admin\System\ActionLogChangeFormatter;
use App\Security\Voter\ContentVoter;
use App\Service\Api\Admin\Content\Page\ApiAdminPageDraftService;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * @extends AbstractAdminPageProcessor<PutPageDraftInput, AdminPageDraft>
 */
final class PutAdminPageDraftProcessor extends AbstractAdminPageProcessor
{
    private ApiAdminPageDraftService $draftService;

    private AdminPageDraftProvider $draftProvider;

    private CurrentUserResolver $currentUserResolver;

    private SitePageEditingGuard $siteGuard;

    private bool $created = false;

    /**
     * Contenu du brouillon avant l'écriture, null s'il n'existait pas
     * @var array|null
     */
    private ?array $previousContent = null;

    /**
     * @param ApiAdminPageDraftService $draftService
     * @param AdminPageDraftProvider $draftProvider
     * @param CurrentUserResolver $currentUserResolver
     * @param SitePageEditingGuard $siteGuard
     * @return void
     */
    #[Required]
    public function setDraftServices(
        ApiAdminPageDraftService $draftService,
        AdminPageDraftProvider $draftProvider,
        CurrentUserResolver $currentUserResolver,
        SitePageEditingGuard $siteGuard,
    ): void {
        $this->draftService = $draftService;
        $this->draftProvider = $draftProvider;
        $this->currentUserResolver = $currentUserResolver;
        $this->siteGuard = $siteGuard;
    }

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminPageDraft
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminPageDraft
    {
        $page = $this->findPage((int) ($uriVariables['id'] ?? 0));
        $this->denyUnlessGranted(ContentVoter::EDIT, $page);
        $content = $data->toContent();
        $this->siteGuard->denyMenuChange($page, $content);
        $this->previousContent = $this->draftService->find($page)?->getData();
        [$draft, $this->created] = $this->draftService->write($page, $content, $this->currentUserResolver->getUser());
        return $this->draftProvider->map($page, $draft);
    }

    /**
     * create à la création du brouillon, update ensuite
     * @param Operation $operation
     * @param mixed $data
     * @return string
     */
    protected function getLogAction(Operation $operation, mixed $data): string
    {
        return ($this->created ? ActionLogAction::CREATE : ActionLogAction::UPDATE)->value;
    }

    /**
     * Parties du contenu modifiées, la ressource renvoyée ne donnant que le titre
     * @param mixed $previous
     * @param mixed $result
     * @param mixed $data
     * @return string[]|null
     */
    protected function getLogChanges(mixed $previous, mixed $result, mixed $data): ?array
    {
        if ($this->previousContent === null || !($data instanceof PutPageDraftInput)) {
            return null;
        }
        return ActionLogChangeFormatter::diff($this->previousContent, $data->toContent(), []);
    }
}
