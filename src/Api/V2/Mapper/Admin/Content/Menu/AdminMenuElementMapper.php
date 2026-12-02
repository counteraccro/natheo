<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion d'un élément de menu en ressource AdminMenuElement
 */

namespace App\Api\V2\Mapper\Admin\Content\Menu;

use App\Api\V2\Concurrency\Etag;
use App\Api\V2\Mapper\Admin\AdminTranslationMapper;
use App\Api\V2\Output\Admin\Content\Menu\AdminMenuElementPage;
use App\Api\V2\Output\Admin\Content\Menu\AdminMenuElementTranslation;
use App\Api\V2\Output\Admin\Content\Page\AdminPageTranslation;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenu;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenuElement;
use App\Entity\Admin\Content\Menu\MenuElement;
use App\Entity\Admin\Content\Menu\MenuElementTranslation;
use App\Enum\Admin\Content\Menu\MenuElementLink;
use App\Enum\Admin\Content\Menu\MenuLinkTarget;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageStatus;

final readonly class AdminMenuElementMapper
{
    /**
     * @param string[] $locales langues du site
     * @param string $locale langue de contenu
     * @param string $defaultLocale langue par défaut du site
     * @param array<int, array{status: int, disabled: bool, category: int, translations: array<string, array{title: string, slug: string}>}> $pages
     *   état des pages liées, indexé par page
     */
    public function __construct(
        private array $locales,
        private string $locale,
        private string $defaultLocale,
        private array $pages,
    ) {}

    /**
     * Ressource seule, avec son menu, son parent et les droits du menu
     * @param MenuElement $element
     * @param Permissions $permissions
     * @return AdminMenuElement
     */
    public function map(MenuElement $element, Permissions $permissions): AdminMenuElement
    {
        $resource = $this->mapFields($element);
        $resource->menu = new AdminMenu();
        $resource->menu->id = (int) $element->getMenu()?->getId();
        $parent = $element->getParent();
        if ($parent !== null) {
            $resource->parent = new AdminMenuElement();
            $resource->parent->id = (int) $parent->getId();
        }
        $resource->permissions = $permissions;
        return $resource;
    }

    /**
     * Arbre des éléments d'un menu, sous-éléments rangés sous leur parent
     * @param MenuElement[] $elements éléments du menu triés par position
     * @return AdminMenuElement[] éléments de premier niveau
     */
    public function mapTree(array $elements): array
    {
        $children = [];
        foreach ($elements as $element) {
            $children[(int) $element->getParent()?->getId()][] = $element;
        }
        return $this->mapLevel($children, 0);
    }

    /**
     * @param array<int, MenuElement[]> $children éléments indexés par id du parent, 0 au premier niveau
     * @param int $parentId
     * @return AdminMenuElement[]
     */
    private function mapLevel(array $children, int $parentId): array
    {
        $level = [];
        foreach ($children[$parentId] ?? [] as $element) {
            $resource = $this->mapFields($element);
            if ($parentId !== 0) {
                $resource->parent = new AdminMenuElement();
                $resource->parent->id = $parentId;
            }
            $resource->etag = Etag::of($resource);
            $resource->children = $this->mapLevel($children, (int) $element->getId());
            $level[] = $resource;
        }
        return $level;
    }

    /**
     * Champs communs à l'élément seul et à l'arbre
     * @param MenuElement $element
     * @return AdminMenuElement
     */
    private function mapFields(MenuElement $element): AdminMenuElement
    {
        $resource = new AdminMenuElement();
        $resource->id = (int) $element->getId();
        $resource->position = (int) $element->getRenderOrder();
        $resource->disabled = (bool) $element->isDisabled();
        $resource->target = $element->getLinkTarget() ?? MenuLinkTarget::LINK_TARGET_SELF->value;
        $resource->layout = $element->getAppliedLayout()?->getSlug();
        $pageId = $element->getPage()?->getId();
        $link = $element->getLink();
        $resource->link = $link->getSlug();
        $resource->translations = AdminTranslationMapper::inSiteOrder(
            $this->locales,
            $element->getMenuElementTranslations(),
            fn(MenuElementTranslation $translation, string $locale) => new AdminMenuElementTranslation(
                $locale,
                (string) $translation->getTextLink(),
                $link === MenuElementLink::URL ? (string) $translation->getExternalLink() : null,
            ),
        );
        $resource->label =
            $resource->getTranslationValue($this->locale, 'label') ??
            ($resource->getTranslationValue($this->defaultLocale, 'label') ?? '');
        $resource->page = $pageId === null ? null : $this->mapPage((int) $pageId);
        return $resource;
    }

    /**
     * @param int $id
     * @return AdminMenuElementPage|null null si la page n'est pas dans l'état des pages
     */
    private function mapPage(int $id): ?AdminMenuElementPage
    {
        $state = $this->pages[$id] ?? null;
        if ($state === null) {
            return null;
        }
        $translations = [];
        foreach ($this->locales as $locale) {
            if (isset($state['translations'][$locale])) {
                $translations[] = new AdminPageTranslation(
                    $locale,
                    $state['translations'][$locale]['title'],
                    $state['translations'][$locale]['slug'],
                );
            }
        }
        $title =
            $state['translations'][$this->locale]['title'] ??
            ($state['translations'][$this->defaultLocale]['title'] ?? '');
        return new AdminMenuElementPage(
            $id,
            $title,
            PageStatus::tryFrom($state['status'])?->getSlug() ?? '',
            $state['disabled'],
            PageCategory::tryFrom($state['category'])?->getSlug() ?? '',
            $translations,
        );
    }
}
