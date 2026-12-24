<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Base des processors d'écriture des menus : recherche, droits, journal des menus qui perdent le défaut
 */

namespace App\Api\V2\State\Processor\Admin\Content\Menu;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Exception\ForbiddenException;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenu;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Api\V2\State\Provider\Admin\Content\Menu\AdminMenuProvider;
use App\Entity\Admin\Content\Menu\Menu;
use App\Enum\Admin\System\ActionLog\ActionLogAction;
use App\Service\Api\Admin\Content\Menu\ApiAdminMenuService;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @template T1
 * @template T2
 * @extends AbstractAdminProcessor<T1, T2>
 */
abstract class AbstractAdminMenuProcessor extends AbstractAdminProcessor
{
    public function __construct(
        protected readonly ApiAdminMenuService $menuService,
        protected readonly AdminMenuProvider $menuProvider,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly TranslatorInterface $translator,
    ) {}

    /**
     * @param int $id
     * @return Menu
     * @throws NotFoundException
     */
    protected function findMenu(int $id): Menu
    {
        return $this->menuService->find($id) ??
            throw new NotFoundException($this->translator->trans('menu.error.not_found', domain: 'menu'));
    }

    /**
     * @param string $attribute droit de ContentVoter
     * @param Menu|null $menu
     * @return void
     * @throws ForbiddenException
     */
    protected function denyUnlessGranted(string $attribute, ?Menu $menu): void
    {
        if ($menu === null || !$this->authorizationChecker->isGranted($attribute, $menu)) {
            throw new ForbiddenException($this->translator->trans('menu.error.forbidden', domain: 'menu'));
        }
    }

    /**
     * Trace chaque menu qui a perdu le défaut au profit du menu écrit
     * @param Operation $operation
     * @param Menu[] $menus
     * @return void
     */
    protected function logUnsetDefaults(Operation $operation, array $menus): void
    {
        foreach ($menus as $menu) {
            $this->log(
                $operation,
                ActionLogAction::UPDATE->value,
                (string) $operation->getShortName(),
                (string) $menu->getId(),
                $menu->getName(),
            );
        }
    }

    /**
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return $resource instanceof AdminMenu ? $resource->name : null;
    }
}
