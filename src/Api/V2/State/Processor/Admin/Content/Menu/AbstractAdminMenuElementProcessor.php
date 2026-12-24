<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Base des processors d'écriture des éléments de menu : recherche, textes reçus, libellé du journal
 */

namespace App\Api\V2\State\Processor\Admin\Content\Menu;

use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Input\Admin\Content\Menu\MenuElementTranslationInput;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenuElement;
use App\Api\V2\State\Provider\Admin\Content\Menu\AdminMenuElementProvider;
use App\Api\V2\State\Provider\Admin\Content\Menu\AdminMenuProvider;
use App\Entity\Admin\Content\Menu\MenuElement;
use App\Entity\Admin\Content\Page\Page;
use App\Service\Api\Admin\Content\Menu\ApiAdminMenuService;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @template T1
 * @template T2
 * @extends AbstractAdminMenuProcessor<T1, T2>
 */
abstract class AbstractAdminMenuElementProcessor extends AbstractAdminMenuProcessor
{
    public function __construct(
        ApiAdminMenuService $menuService,
        AdminMenuProvider $menuProvider,
        AuthorizationCheckerInterface $authorizationChecker,
        private readonly TranslatorInterface $translator,
        protected readonly AdminMenuElementProvider $elementProvider,
    ) {
        parent::__construct($menuService, $menuProvider, $authorizationChecker, $translator);
    }

    /**
     * @param int $id
     * @return MenuElement
     * @throws NotFoundException
     */
    protected function findElement(int $id): MenuElement
    {
        return $this->menuService->findElement($id) ??
            throw new NotFoundException($this->translator->trans('menu.error.element_not_found', domain: 'menu'));
    }

    /**
     * Page désignée par son IRI
     * @param int $id
     * @return Page
     * @throws NotFoundException
     */
    protected function findPage(int $id): Page
    {
        return $this->menuService->findPages([$id])[0] ??
            throw new NotFoundException($this->translator->trans('page.error.not_found', domain: 'page'));
    }

    /**
     * @param MenuElementTranslationInput[]|null $translations
     * @return array<string, array{label: string, url: string|null}>
     */
    protected function toElementTexts(?array $translations): array
    {
        $texts = [];
        foreach ($translations ?? [] as $translation) {
            $texts[$translation->locale] = ['label' => $translation->label, 'url' => $translation->url];
        }
        return $texts;
    }

    /**
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return $resource instanceof AdminMenuElement ? $resource->label : null;
    }
}
