<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de DELETE /admin/pages/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Page;

use App\Entity\Admin\Content\Comment\Comment;
use App\Entity\Admin\Content\Page\Page;
use App\Enum\Admin\System\Option\SystemOption;

class AdminPageDeleteTest extends AdminPageTestCase
{
    /**
     * Page supprimée avec ses commentaires et journalisée
     * @return void
     */
    public function testDelete(): void
    {
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'Ancienne');
        $comment = $this->createComment($page);

        $response = $this->requestV2('DELETE', '/admin/pages/' . $page->getId(), headers: $headers);
        $this->assertEquals(204, $response->getStatusCode());
        $this->assertNull($this->reload(Page::class, $page->getId()));
        $this->assertNull($this->reload(Comment::class, $comment->getId()));
        $this->assertSame([['delete', 'AdminPage', (string) $page->getId(), 'Ancienne']], $this->logs());
    }

    /**
     * Refus : landing page, page vers laquelle mène un élément de menu (409), page d'un autre (403), page inconnue
     * @return void
     */
    public function testRefused(): void
    {
        $headers = $this->contributorHeaders($user);
        $landing = $this->createTitledPage($user, 'Accueil', ['landingPage' => true]);
        $linked = $this->createTitledPage($user, 'Liée');
        $menu = $this->createMenu();
        for ($i = 0; $i < 2; $i++) {
            $this->createMenuElement($menu, null, $linked);
        }
        $other = $this->createTitledPage(null, 'Autre');

        $this->assertProblem($this->requestV2('DELETE', '/admin/pages/' . $landing->getId(), headers: $headers), 409);
        $content = $this->assertProblem(
            $this->requestV2('DELETE', '/admin/pages/' . $linked->getId(), headers: $headers),
            409,
        );
        $this->assertStringContainsString('2', $content['detail']);
        $content = $this->assertProblem(
            $this->requestV2('DELETE', '/admin/pages/' . $other->getId(), headers: $headers),
            403,
        );
        $this->assertSame($this->translator->trans('page.error.forbidden', domain: 'page'), $content['detail']);
        $this->assertProblem($this->requestV2('DELETE', '/admin/pages/999999', headers: $headers), 404);

        $this->setSystemOption(SystemOption::DATA_DELETION, false);
        $this->assertProblem(
            $this->requestV2('DELETE', '/admin/pages/' . $other->getId(), headers: $this->adminHeaders()),
            403,
        );
        $this->assertSame([], $this->logs());
    }
}
