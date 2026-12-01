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
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenu;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;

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
        $unset = $this->menuService->update(
            $menu,
            $data->name,
            MenuPosition::tryFromSlug($data->position),
            MenuType::tryFromSlug($data->type),
            $data->disabled,
            $data->defaultMenu,
        );
        $this->logUnsetDefaults($operation, $unset);
        return $this->menuProvider->map($menu);
    }
}
