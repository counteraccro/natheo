<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Processor de POST /admin/menu_elements, avec le droit de modification du menu
 */

namespace App\Api\V2\State\Processor\Admin\Content\Menu;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\Content\Menu\CreateMenuElementInput;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenuElement;
use App\Enum\Admin\Content\Menu\MenuElementLink;
use App\Security\Voter\ContentVoter;

/**
 * @extends AbstractAdminMenuElementProcessor<CreateMenuElementInput, AdminMenuElement>
 */
final class CreateAdminMenuElementProcessor extends AbstractAdminMenuElementProcessor
{
    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminMenuElement
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminMenuElement
    {
        $menu = $this->findMenu((int) $data->menu?->id);
        $this->denyUnlessGranted(ContentVoter::EDIT, $menu);
        $link = $data->resolveLink();
        $element = $this->menuService->createElement(
            $menu,
            $data->parent === null ? null : $this->findElement($data->parent->id),
            $this->toElementTexts($data->translations),
            $link === MenuElementLink::PAGE && $data->page !== null ? $this->findPage($data->page->id) : null,
            $data->target,
            $data->disabled,
            $data->layout,
            $link,
        );
        return $this->elementProvider->map($element);
    }
}
