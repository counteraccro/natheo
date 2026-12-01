<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Tests de DELETE /admin/menu_elements/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Menu;

use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Menu\MenuElement;
use App\Entity\Admin\Content\Menu\MenuElementTranslation;

class AdminMenuElementDeleteTest extends AdminMenuTestCase
{
    /**
     * L'élément part avec ses descendants et leurs traductions, les éléments suivants remontent
     * @return void
     */
    public function testDelete(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $a = $this->createLabelledElement($menu, 'A', 1);
        $b = $this->createLabelledElement($menu, 'B', 2);
        $child = $this->createLabelledElement($menu, 'A1', 1, $a);
        $grandChild = $this->createLabelledElement($menu, 'A11', 1, $child);
        $ids = [$a->getId(), $child->getId(), $grandChild->getId()];

        $response = $this->requestV2('DELETE', '/admin/menu_elements/' . $a->getId(), headers: $headers);
        $this->assertEquals(204, $response->getStatusCode());

        $this->em->clear();
        $this->assertSame([], $this->em->getRepository(MenuElement::class)->findBy(['id' => $ids]));
        $this->assertSame([], $this->em->getRepository(MenuElementTranslation::class)->findBy(['menuElement' => $ids]));
        $this->assertSame(1, $this->reload(MenuElement::class, $b->getId())->getRenderOrder());
        $this->assertCount(1, $this->reload(Menu::class, $menu->getId())->getMenuElements());
        $this->assertSame([['delete', 'AdminMenuElement', (string) $ids[0], 'A']], $this->logs());
    }

    /**
     * Élément du menu d'un autre contributeur ou sans droit de suppression : 403 ; élément inconnu : 404
     * @return void
     */
    public function testRights(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $mine = $this->createLabelledElement($this->createNamedMenu($user, 'Principal'), 'A', 1);
        $foreign = $this->createLabelledElement(
            $this->createNamedMenu($this->createUserContributeur(), 'Autre'),
            'X',
            1,
        );

        $this->assertProblem(
            $this->requestV2('DELETE', '/admin/menu_elements/' . $foreign->getId(), headers: $headers),
            403,
        );
        $this->assertProblem($this->requestV2('DELETE', '/admin/menu_elements/999999', headers: $headers), 404);
        $this->assertNotNull($this->reload(MenuElement::class, $foreign->getId()));

        $this->setAllowDelete(false);
        $this->assertProblem(
            $this->requestV2('DELETE', '/admin/menu_elements/' . $mine->getId(), headers: $headers),
            403,
        );
        $this->assertNotNull($this->reload(MenuElement::class, $mine->getId()));
    }
}
