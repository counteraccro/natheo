<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider d'une page de l'administration, avec son contenu et son état
 */

namespace App\Api\V2\State\Provider\Admin\Content\Page;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Mapper\Admin\Content\Page\AdminPageMapper;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Api\V2\Security\AdminPermissionResolver;
use App\Entity\Admin\Content\Page\Page;
use App\Service\Api\Admin\Content\Menu\ApiAdminMenuService;
use App\Service\Api\Admin\Content\Page\ApiAdminPageService;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminPage>
 */
final readonly class AdminPageProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminPageService $pageService,
        private ApiAdminMenuService $menuService,
        private AdminPermissionResolver $permissionResolver,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminPage
     * @throws NotFoundException
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminPage
    {
        $page =
            $this->pageService->find((int) ($uriVariables['id'] ?? 0)) ??
            throw new NotFoundException($this->translator->trans('page.error.not_found', domain: 'page'));

        // Page désignée par son IRI dans un corps de requête : seule son identité sert
        if ($context['api_denormalize'] ?? false) {
            $resource = new AdminPage();
            $resource->id = (int) $page->getId();
            return $resource;
        }
        return $this->map($page);
    }

    /**
     * Ressource complète d'une page, partagée avec les processors
     * @param Page $page
     * @return AdminPage
     */
    public function map(Page $page): AdminPage
    {
        $id = (int) $page->getId();
        $permissions = $this->permissionResolver->forContent($page);
        $translations = $this->pageService->getTranslations([$id])[$id] ?? [];
        return (new AdminPageMapper($this->pageService->getLocales()))->map(
            $page,
            AdminPageMapper::titleOf(
                $translations,
                $this->pageService->getContentLocale(),
                $this->pageService->getDefaultLocale(),
            ),
            $this->pageService->getMenus([$id])[$id] ?? [],
            $this->pageService->getTags([$id])[$id] ?? [],
            $this->pageService->getBlockFaqs($page),
            $this->pageService->getBlockCarousels($page),
            ['count' => $this->pageService->countComments($page), 'draft' => $this->pageService->hasDraft($page)],
            $permissions,
            $this->menuService->getPageMenuLocker()($page, $permissions->edit)?->getSlug(),
            $this->pageService->getPublicationRights($page, $permissions->edit),
            $this->pageService->getLinks($page),
        );
    }
}
