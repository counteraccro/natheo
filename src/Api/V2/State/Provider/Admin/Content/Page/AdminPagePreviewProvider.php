<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider du rendu d'une page en cours d'édition
 */

namespace App\Api\V2\State\Provider\Admin\Content\Page;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Filter\Admin\IdentifierFilter;
use App\Api\V2\Resource\Admin\Content\Page\AdminPagePreview;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageRevision;
use App\Security\Voter\ContentVoter;
use App\Service\Api\Admin\Content\Page\ApiAdminPageRevisionService;
use App\Service\Api\Admin\Content\Page\ApiAdminPageService;
use App\Service\Front\FrontPreviewService;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminPagePreview>
 */
final readonly class AdminPagePreviewProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminPageService $pageService,
        private ApiAdminPageRevisionService $revisionService,
        private FrontPreviewService $previewService,
        private AuthorizationCheckerInterface $authorizationChecker,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminPagePreview
     * @throws ForbiddenException sans le droit de modifier la page
     * @throws NotFoundException page inconnue, ou sauvegarde inconnue ou d'une autre page
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminPagePreview
    {
        $page =
            $this->pageService->find((int) ($uriVariables['id'] ?? 0)) ??
            throw new NotFoundException($this->translator->trans('page.error.not_found', domain: 'page'));
        if (!$this->authorizationChecker->isGranted(ContentVoter::EDIT, $page)) {
            throw new ForbiddenException($this->translator->trans('page.error.forbidden', domain: 'page'));
        }

        $preview = $this->previewService->getEditingPreview(
            $page,
            $this->pageService->getContentLocale(),
            $this->findRevision($page, IdentifierFilter::getValue($operation, 'revision')),
        );
        $resource = new AdminPagePreview();
        $resource->id = (int) $page->getId();
        $resource->page = $preview['page'];
        $resource->contents = $preview['contents'];
        return $resource;
    }

    /**
     * @param Page $page
     * @param int|null $id
     * @return PageRevision|null null sans sauvegarde demandée
     * @throws NotFoundException
     */
    private function findRevision(Page $page, ?int $id): ?PageRevision
    {
        if ($id === null) {
            return null;
        }
        $revision = $this->revisionService->find($id);
        if ($revision?->getPage()?->getId() !== $page->getId()) {
            throw new NotFoundException($this->translator->trans('page.error.revision_not_found', domain: 'page'));
        }
        return $revision;
    }
}
