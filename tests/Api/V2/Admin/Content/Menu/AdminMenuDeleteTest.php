<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de DELETE /admin/menus/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Menu;

use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Menu\MenuElement;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Enum\Admin\Content\Page\PageStatus;

class AdminMenuDeleteTest extends AdminMenuTestCase
{
    /**
     * Le menu part avec ses éléments, quitte les pages hors ligne qui l'affichent et la liste des brouillons
     * @return void
     */
    public function testDelete(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $kept = $this->createNamedMenu(null, 'Gardé');
        $parent = $this->createLabelledElement($menu, 'Contact', 1);
        $child = $this->createLabelledElement($menu, 'Équipe', 1, $parent);
        $offline = $this->createTitledPage(null, 'Brouillon', ['status' => PageStatus::DRAFT->value]);
        $this->createPageMenu($offline, $menu);
        $published = $this->createTitledPage(null, 'Accueil');
        $draft = $this->createPageDraft($published, [$kept->getId(), $menu->getId()]);
        $menuId = $menu->getId();
        $elementIds = [$parent->getId(), $child->getId()];

        $response = $this->requestV2('DELETE', '/admin/menus/' . $menuId, headers: $headers);
        $this->assertEquals(204, $response->getStatusCode());
        $this->assertNull($this->reload(Menu::class, $menuId));
        foreach ($elementIds as $id) {
            $this->assertNull($this->reload(MenuElement::class, $id));
        }
        $this->assertCount(0, $this->reload(Page::class, $offline->getId())->getMenus());
        $this->assertSame([$kept->getId()], $this->reload(PageDraft::class, $draft->getId())->getData()['menus']);
        $this->assertSame([['delete', 'AdminMenu', (string) $menuId, 'Principal']], $this->logs());
    }

    /**
     * Refusé pour le menu par défaut, un menu affiché par une page en ligne, le menu d'un autre ou sans droit de
     * suppression
     * @return void
     */
    public function testRefused(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $default = $this->createNamedMenu($user, 'Défaut', ['defaultMenu' => true]);
        $used = $this->createNamedMenu($user, 'Utilisé');
        $this->createPageMenu($this->createTitledPage(null, 'Accueil'), $used);
        $other = $this->createNamedMenu($this->createUserContributeur(), 'Autre');
        $mine = $this->createNamedMenu($user, 'Libre');

        $this->assertProblem($this->requestV2('DELETE', '/admin/menus/' . $default->getId(), headers: $headers), 409);
        $content = $this->assertProblem(
            $this->requestV2('DELETE', '/admin/menus/' . $used->getId(), headers: $headers),
            409,
        );
        $this->assertSame(
            $this->translator->trans('menu.error.delete_online', ['nb' => 1], 'menu'),
            $content['detail'],
        );
        $this->assertProblem($this->requestV2('DELETE', '/admin/menus/' . $other->getId(), headers: $headers), 403);

        $this->setAllowDelete(false);
        $this->assertProblem($this->requestV2('DELETE', '/admin/menus/' . $mine->getId(), headers: $headers), 403);
        $this->assertSame([], $this->logs());
    }
}
