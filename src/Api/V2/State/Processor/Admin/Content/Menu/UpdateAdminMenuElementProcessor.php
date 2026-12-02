<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Processor de PATCH /admin/menu_elements/{id} : droit de modification du menu, de désactivation pour le statut
 */

namespace App\Api\V2\State\Processor\Admin\Content\Menu;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\Content\Menu\UpdateMenuElementInput;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenuElement;

/**
 * @extends AbstractAdminMenuElementProcessor<UpdateMenuElementInput, AdminMenuElement>
 */
final class UpdateAdminMenuElementProcessor extends AbstractAdminMenuElementProcessor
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
        $element = $this->findElement((int) ($uriVariables['id'] ?? 0));
        foreach ($this->getUpdateAttributes($data, (bool) $element->isDisabled()) as $attribute) {
            $this->denyUnlessGranted($attribute, $element->getMenu());
        }
        $parent = $data->getParent();
        $page = $data->getPage();
        $element = $this->menuService->updateElement(
            $element,
            $this->toElementTexts($data->translations),
            $data->disabled,
            $data->target,
            $data->isParentSent() ? [$parent === null ? null : $this->findElement($parent->id)] : null,
            $data->isPageSent() ? [$page === null ? null : $this->findPage($page->id)] : null,
            $data->position,
            $data->isLayoutSent() ? [$data->getLayout()] : null,
        );
        return $this->elementProvider->map($element);
    }
}
