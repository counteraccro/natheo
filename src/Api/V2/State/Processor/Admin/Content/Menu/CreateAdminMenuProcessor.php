<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Processor de POST /admin/menus
 */

namespace App\Api\V2\State\Processor\Admin\Content\Menu;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\Content\Menu\CreateMenuInput;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenu;
use App\Api\V2\Security\CurrentUserResolver;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * @extends AbstractAdminMenuProcessor<CreateMenuInput, AdminMenu>
 */
final class CreateAdminMenuProcessor extends AbstractAdminMenuProcessor
{
    private CurrentUserResolver $currentUserResolver;

    /**
     * @param CurrentUserResolver $currentUserResolver
     * @return void
     */
    #[Required]
    public function setCurrentUserResolver(CurrentUserResolver $currentUserResolver): void
    {
        $this->currentUserResolver = $currentUserResolver;
    }

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminMenu
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminMenu
    {
        [$menu, $unset] = $this->menuService->create(
            $this->currentUserResolver->getUser(),
            $data->name,
            MenuPosition::tryFromSlug($data->position) ?? MenuPosition::POSITION_HEADER,
            MenuType::tryFromSlug($data->type) ?? MenuType::HEADER_SIDE_BAR,
            $data->disabled,
            $data->defaultMenu,
        );
        $this->logUnsetDefaults($operation, $unset);
        return $this->menuProvider->map($menu);
    }
}
