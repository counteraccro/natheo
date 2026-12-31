<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Processor de POST /admin/page_revisions, hors du journal des actions : une sauvegarde automatique n'est pas
 * une action de l'utilisateur
 */

namespace App\Api\V2\State\Processor\Admin\Content\Page;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Input\Admin\Content\Page\CreatePageRevisionInput;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Resource\Admin\Content\Page\AdminPageRevision;
use App\Api\V2\Security\CurrentUserResolver;
use App\Api\V2\Security\SitePageEditingGuard;
use App\Api\V2\State\Provider\Admin\Content\Page\AdminPageRevisionProvider;
use App\Security\Voter\ContentVoter;
use App\Service\Api\Admin\Content\Page\ApiAdminPageRevisionService;
use App\Service\Api\Admin\Content\Page\ApiAdminPageService;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProcessorInterface<CreatePageRevisionInput, AdminPageRevision>
 */
final readonly class CreateAdminPageRevisionProcessor implements ProcessorInterface
{
    public function __construct(
        private ApiAdminPageService $pageService,
        private ApiAdminPageRevisionService $revisionService,
        private AdminPageRevisionProvider $revisionProvider,
        private CurrentUserResolver $currentUserResolver,
        private SitePageEditingGuard $siteGuard,
        private AuthorizationCheckerInterface $authorizationChecker,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminPageRevision
     * @throws ForbiddenException sans utilisateur, sans droit sur la page ou au-delà de ce que permet le site
     * @throws NotFoundException
     */
    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): AdminPageRevision {
        $user = $this->currentUserResolver->getUser() ?? throw new ForbiddenException();
        $content = (array) $data->content?->toContent();
        $page = null;
        if ($data->page === null) {
            $this->siteGuard->denyNewPage();
        } else {
            $page =
                $this->pageService->find($data->page->id) ??
                throw new NotFoundException($this->translator->trans('page.error.not_found', domain: 'page'));
            if (!$this->authorizationChecker->isGranted(ContentVoter::EDIT, $page)) {
                throw new ForbiddenException($this->translator->trans('page.error.forbidden', domain: 'page'));
            }
            $this->siteGuard->denyMenuChange($page, $content);
        }
        $revision = $this->revisionService->create($page, $user, $content);
        return $this->revisionProvider->summary(
            (int) $revision->getId(),
            $page?->getId(),
            new AdminAuthor((int) $user->getId(), (string) $user->getLogin()),
            $revision->getCreatedAt(),
        );
    }
}
