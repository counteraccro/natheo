<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion d'un menu en ressource AdminMenu
 */

namespace App\Api\V2\Mapper\Admin\Content\Menu;

use App\Api\V2\Mapper\Admin\Content\Page\AdminPageMapper;
use App\Api\V2\Output\Admin\Content\Menu\AdminMenuPage;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\Content\Menu\AdminMenu;
use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Menu\MenuElement;
use App\Entity\Admin\Content\Page\Page;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use App\Enum\Admin\Content\Page\PageStatus;

final readonly class AdminMenuMapper
{
    /**
     * @param string $locale langue de contenu
     * @param string $defaultLocale langue par défaut du site
     */
    public function __construct(private string $locale, private string $defaultLocale) {}

    /**
     * Ressource complète, avec l'arbre de ses éléments et les pages qui l'affichent
     * @param Menu $menu
     * @param MenuElement[] $elements éléments du menu triés par position
     * @param AdminMenuElementMapper $elementMapper
     * @param Page[] $pages pages qui affichent le menu
     * @param array<int, array<string, array{title: string, slug: string}>> $pageTranslations titre et slug par page
     *   puis par langue
     * @param callable(Page): Permissions $pagePermissions droits de l'utilisateur sur une page
     * @param callable(Page, Permissions): ?string $pageMenuLock slug de MenuPageLock d'une page, d'après ses droits
     * @param Permissions $permissions
     * @return AdminMenu
     */
    public function map(
        Menu $menu,
        array $elements,
        AdminMenuElementMapper $elementMapper,
        array $pages,
        array $pageTranslations,
        callable $pagePermissions,
        callable $pageMenuLock,
        Permissions $permissions,
    ): AdminMenu {
        $user = $menu->getUser();
        $resource = $this->mapSummary(
            $menu,
            count($elements),
            count($pages),
            $user === null ? null : new AdminAuthor((int) $user->getId(), (string) $user->getLogin()),
            $permissions,
        );
        $resource->elements = $elementMapper->mapTree($elements);
        foreach ($pages as $page) {
            $rights = $pagePermissions($page);
            $resource->pages[] = new AdminMenuPage(
                (int) $page->getId(),
                AdminPageMapper::titleOf(
                    $pageTranslations[(int) $page->getId()] ?? [],
                    $this->locale,
                    $this->defaultLocale,
                ),
                PageStatus::tryFrom((int) $page->getStatus())?->getSlug() ?? '',
                (bool) $page->isDisabled(),
                $rights,
                $pageMenuLock($page, $rights),
            );
        }
        return $resource;
    }

    /**
     * Ressource d'une collection, compteurs et auteur lus par la requête
     * @param Menu $menu
     * @param int $elementCount
     * @param int $pageCount
     * @param AdminAuthor|null $author
     * @param Permissions $permissions
     * @return AdminMenu
     */
    public function mapSummary(
        Menu $menu,
        int $elementCount,
        int $pageCount,
        ?AdminAuthor $author,
        Permissions $permissions,
    ): AdminMenu {
        $resource = new AdminMenu();
        $resource->id = (int) $menu->getId();
        $resource->name = (string) $menu->getName();
        $resource->position = MenuPosition::tryFrom((int) $menu->getPosition())?->getSlug() ?? '';
        $resource->type = MenuType::tryFrom((int) $menu->getType())?->getSlug() ?? '';
        $resource->defaultMenu = (bool) $menu->isDefaultMenu();
        $resource->disabled = (bool) $menu->isDisabled();
        $resource->elementCount = $elementCount;
        $resource->pageCount = $pageCount;
        $resource->author = $author;
        $resource->createdAt = $menu->getCreatedAt()?->format(\DateTimeInterface::ATOM);
        $resource->updatedAt = $menu->getUpdateAt()?->format(\DateTimeInterface::ATOM);
        $resource->permissions = $permissions;
        return $resource;
    }
}
