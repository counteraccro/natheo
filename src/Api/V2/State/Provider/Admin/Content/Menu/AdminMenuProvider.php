<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider d'un menu de l'administration, avec l'arbre de ses éléments
 */

namespace App\Api\V2\State\Provider\Admin\Content\Menu;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Mapper\Admin\Content\Menu\AdminMenuElementMapper;
use App\Api\V2\Mapper\Admin\Content\Menu\AdminMenuMapper;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenu;
use App\Api\V2\Security\AdminPermissionResolver;
use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Page\Page;
use App\Service\Api\Admin\Content\Menu\ApiAdminMenuService;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminMenu>
 */
final readonly class AdminMenuProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminMenuService $menuService,
        private AdminPermissionResolver $permissionResolver,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminMenu
     * @throws NotFoundException
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminMenu
    {
        $menu =
            $this->menuService->find((int) ($uriVariables['id'] ?? 0)) ??
            throw new NotFoundException($this->translator->trans('menu.error.not_found', domain: 'menu'));

        // Menu désigné par son IRI dans un corps de requête : seule son identité sert
        if ($context['api_denormalize'] ?? false) {
            $resource = new AdminMenu();
            $resource->id = (int) $menu->getId();
            return $resource;
        }
        return $this->map($menu);
    }

    /**
     * Ressource complète d'un menu, partagée avec les processors
     * @param Menu $menu
     * @return AdminMenu
     */
    public function map(Menu $menu): AdminMenu
    {
        $elements = $this->menuService->getTree($menu);
        $pageIds = array_values(
            array_unique(array_filter(array_map(fn($element) => $element->getPage()?->getId(), $elements))),
        );
        $pages = $menu->getPages()->toArray();
        usort($pages, fn(Page $a, Page $b) => $a->getId() <=> $b->getId());

        $locker = $this->menuService->getPageMenuLocker();
        $locale = $this->menuService->getContentLocale();
        $defaultLocale = $this->menuService->getDefaultLocale();
        return (new AdminMenuMapper($locale, $defaultLocale))->map(
            $menu,
            $elements,
            new AdminMenuElementMapper(
                $this->menuService->getLocales(),
                $locale,
                $defaultLocale,
                $this->menuService->getPageStates($pageIds),
            ),
            $pages,
            $this->menuService->getPageTranslations(array_map(fn(Page $page) => (int) $page->getId(), $pages)),
            fn(Page $page) => $this->permissionResolver->forContent($page),
            fn(Page $page, Permissions $rights) => $locker($page, $rights->edit)?->getSlug(),
            $this->permissionResolver->forContent($menu),
        );
    }
}
