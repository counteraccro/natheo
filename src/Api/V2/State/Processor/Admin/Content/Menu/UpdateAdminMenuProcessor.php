<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Processor de PATCH /admin/menus/{id}
 */

namespace App\Api\V2\State\Processor\Admin\Content\Menu;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\Content\Menu\UpdateMenuInput;
use App\Api\V2\Output\Admin\Content\Menu\AdminMenuMovedPage;
use App\Api\V2\Output\Admin\Content\Page\AdminPageMenu;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenu;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Page\Page;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use App\Enum\Admin\System\ActionLog\ActionLogAction;

/**
 * @extends AbstractAdminMenuProcessor<UpdateMenuInput, AdminMenu>
 */
final class UpdateAdminMenuProcessor extends AbstractAdminMenuProcessor
{
    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminMenu
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminMenu
    {
        $menu = $this->findMenu((int) ($uriVariables['id'] ?? 0));
        foreach ($this->getUpdateAttributes($data, (bool) $menu->isDisabled()) as $attribute) {
            $this->denyUnlessGranted($attribute, $menu);
        }
        $result = $this->menuService->update(
            $menu,
            $data->name,
            MenuPosition::tryFromSlug($data->position),
            MenuType::tryFromSlug($data->type),
            $data->disabled,
            $data->defaultMenu,
            $data->pages === null ? null : $this->findPages($data->pages),
        );
        $this->logUnsetDefaults($operation, $result['unset']);
        $this->logLeftMenus($operation, $result['moved']);

        $resource = $this->menuProvider->map($menu);
        $resource->movedPages = $this->mapMovedPages($result['moved']);
        return $resource;
    }

    /**
     * @param AdminPage[] $pages pages désignées par leur IRI
     * @return Page[]
     */
    private function findPages(array $pages): array
    {
        return $this->menuService->findPages(array_map(fn(AdminPage $page) => $page->id, $pages));
    }

    /**
     * Trace chaque menu qui a perdu une page au profit du menu écrit
     * @param Operation $operation
     * @param list<array{page: Page, from: Menu}> $moved
     * @return void
     */
    private function logLeftMenus(Operation $operation, array $moved): void
    {
        $menus = [];
        foreach ($moved as $move) {
            $menus[(int) $move['from']->getId()] = $move['from'];
        }
        foreach ($menus as $id => $menu) {
            $this->log(
                $operation,
                ActionLogAction::UPDATE->value,
                (string) $operation->getShortName(),
                (string) $id,
                $menu->getName(),
            );
        }
    }

    /**
     * @param list<array{page: Page, from: Menu}> $moved
     * @return AdminMenuMovedPage[]
     */
    private function mapMovedPages(array $moved): array
    {
        if ($moved === []) {
            return [];
        }
        $titles = $this->menuService->getPageTitles(array_map(fn(array $move) => (int) $move['page']->getId(), $moved));
        return array_map(
            fn(array $move) => new AdminMenuMovedPage(
                (int) $move['page']->getId(),
                $titles[(int) $move['page']->getId()] ?? '',
                new AdminPageMenu(
                    (int) $move['from']->getId(),
                    (string) $move['from']->getName(),
                    MenuPosition::tryFrom((int) $move['from']->getPosition())?->getSlug() ?? '',
                ),
            ),
            $moved,
        );
    }
}
