<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion d'une page en ressource AdminPage
 */

namespace App\Api\V2\Mapper\Admin\Content\Page;

use App\Api\V2\Output\Admin\Content\Page\AdminPageMenu;
use App\Api\V2\Output\Admin\Content\Page\AdminPageTranslation;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Entity\Admin\Content\Page\Page;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Content\Page\PageValidationStatus;

final readonly class AdminPageMapper
{
    /**
     * @param string[] $locales langues du site
     */
    public function __construct(private array $locales) {}

    /**
     * Ressource d'une collection, titre, traductions et menus lus par les requêtes de la collection
     * @param Page $page
     * @param string|null $title
     * @param array<string, array{title: string, slug: string}> $translations titre et slug par langue
     * @param array<int, array{id: int, name: string, position: int}> $menus menus affichés par la page
     * @param Permissions $permissions
     * @param string|null $menuLock slug de MenuPageLock
     * @return AdminPage
     */
    public function mapSummary(
        Page $page,
        ?string $title,
        array $translations,
        array $menus,
        Permissions $permissions,
        ?string $menuLock,
    ): AdminPage {
        $resource = new AdminPage();
        $resource->id = (int) $page->getId();
        $resource->title = (string) $title;
        $resource->status = PageStatus::tryFrom((int) $page->getStatus())?->getSlug() ?? '';
        $resource->disabled = (bool) $page->isDisabled();
        $resource->validationStatus = PageValidationStatus::tryFrom($page->getValidationStatus())?->getSlug() ?? '';
        $resource->category = PageCategory::tryFrom((int) $page->getCategory())?->getSlug() ?? '';
        foreach ($this->locales as $locale) {
            if (isset($translations[$locale])) {
                $resource->translations[] = new AdminPageTranslation(
                    $locale,
                    $translations[$locale]['title'],
                    $translations[$locale]['slug'],
                );
            }
        }
        $resource->menus = array_map(
            fn(array $menu) => new AdminPageMenu(
                (int) $menu['id'],
                (string) $menu['name'],
                MenuPosition::tryFrom((int) $menu['position'])?->getSlug() ?? '',
            ),
            $menus,
        );
        $resource->updatedAt = $page->getUpdateAt()?->format(\DateTimeInterface::ATOM);
        $resource->permissions = $permissions;
        $resource->menuLock = $menuLock;
        return $resource;
    }
}
