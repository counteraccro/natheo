<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider d'un élément de menu de l'administration
 */

namespace App\Api\V2\State\Provider\Admin\Content\Menu;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Mapper\Admin\Content\Menu\AdminMenuElementMapper;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenuElement;
use App\Api\V2\Security\AdminPermissionResolver;
use App\Entity\Admin\Content\Menu\MenuElement;
use App\Service\Api\Admin\Content\Menu\ApiAdminMenuService;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminMenuElement>
 */
final readonly class AdminMenuElementProvider implements ProviderInterface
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
     * @return AdminMenuElement
     * @throws NotFoundException
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminMenuElement
    {
        $element =
            $this->menuService->findElement((int) ($uriVariables['id'] ?? 0)) ??
            throw new NotFoundException($this->translator->trans('menu.error.element_not_found', domain: 'menu'));

        // Élément désigné par son IRI dans un corps de requête : seuls son identité et son menu servent
        if ($context['api_denormalize'] ?? false) {
            $resource = new AdminMenuElement();
            $resource->id = (int) $element->getId();
            return $resource;
        }
        return $this->map($element);
    }

    /**
     * Ressource complète d'un élément, partagée avec les processors
     * @param MenuElement $element
     * @return AdminMenuElement
     */
    public function map(MenuElement $element): AdminMenuElement
    {
        $pageId = $element->getPage()?->getId();
        $mapper = new AdminMenuElementMapper(
            $this->menuService->getLocales(),
            $this->menuService->getContentLocale(),
            $this->menuService->getDefaultLocale(),
            $this->menuService->getPageStates($pageId === null ? [] : [(int) $pageId]),
        );
        return $mapper->map($element, $this->permissionResolver->forContent($element->getMenu()));
    }
}
