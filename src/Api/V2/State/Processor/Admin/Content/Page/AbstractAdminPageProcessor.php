<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Base des processors d'écriture des pages de l'administration
 */

namespace App\Api\V2\State\Processor\Admin\Content\Page;

use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Api\V2\Resource\Admin\Content\Page\AdminPageDraft;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Api\V2\State\Provider\Admin\Content\Page\AdminPageProvider;
use App\Entity\Admin\Content\Page\Page;
use App\Service\Api\Admin\Content\Page\ApiAdminPageService;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @template T1
 * @template T2
 * @extends AbstractAdminProcessor<T1, T2>
 */
abstract class AbstractAdminPageProcessor extends AbstractAdminProcessor
{
    public function __construct(
        protected readonly ApiAdminPageService $pageService,
        protected readonly AdminPageProvider $pageProvider,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        protected readonly TranslatorInterface $translator,
    ) {}

    /**
     * @param int $id
     * @return Page
     * @throws NotFoundException
     */
    protected function findPage(int $id): Page
    {
        return $this->pageService->find($id) ??
            throw new NotFoundException($this->translator->trans('page.error.not_found', domain: 'page'));
    }

    /**
     * @param string $attribute droit de ContentVoter
     * @param Page $page
     * @return void
     * @throws ForbiddenException
     */
    protected function denyUnlessGranted(string $attribute, Page $page): void
    {
        if (!$this->authorizationChecker->isGranted($attribute, $page)) {
            throw new ForbiddenException($this->translator->trans('page.error.forbidden', domain: 'page'));
        }
    }

    /**
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return $resource instanceof AdminPage || $resource instanceof AdminPageDraft ? $resource->title : null;
    }
}
