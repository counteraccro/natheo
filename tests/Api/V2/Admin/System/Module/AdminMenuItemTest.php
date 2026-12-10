<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Tests des ressources AdminMenuItem : entrées du menu visibles selon le rôle de l'utilisateur de la session
 */

namespace App\Tests\Api\V2\Admin\System\Module;

use App\Api\V2\Resource\Admin\System\Module\AdminMenuItem;
use App\Enum\Admin\Comment\CommentStatus;
use App\Enum\Admin\Content\Page\PageValidationStatus;
use App\Enum\Admin\System\Options\OptionSystem;
use App\Service\Admin\System\OptionSystemService;
use App\Tests\Api\V2\AppApiV2TestCase;

class AdminMenuItemTest extends AppApiV2TestCase
{
    /**
     * Refus sans session et avec une session ouverte par un token public
     * @return void
     */
    public function testAccess(): void
    {
        $user = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $publicSession = $this->sessionHeaders($user);

        $this->assertProblem($this->requestV2('GET', '/admin/menu_items', self::HEADER_NONE), 401);
        $this->assertProblem($this->requestV2('GET', '/admin/menu_items', headers: $publicSession), 403);
    }

    /**
     * Liste plate dans l'ordre du menu, filtrée par rôle, avec adresses, raccourcis et badges
     * @return void
     */
    public function testCollection(): void
    {
        $this->createComment(customData: ['status' => CommentStatus::WAIT_VALIDATION->value]);
        $headers = $this->adminSessionHeaders(
            $this->createUserContributeur(['disabled' => false, 'anonymous' => false]),
        );

        $response = $this->requestV2('GET', '/admin/menu_items', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminMenuItem::class);
        $items = array_column($this->decode($response)['member'], null, 'id');

        $this->assertSame(
            ['dashboard', 'content', 'menu', 'menu_index', 'menu_new'],
            array_slice(array_keys($items), 0, 5),
        );
        $this->assertArrayNotHasKey('system', $items);
        $this->assertArrayNotHasKey('tools', $items);

        $this->assertNull($items['content']['parent']);
        $this->assertNull($items['content']['module']);
        $this->assertNull($items['content']['legacyUrl']);
        $this->assertSame('page', $items['page_new']['parent']);
        $this->assertSame('page', $items['page_new']['module']);
        $this->assertNull($items['page_new']['legacyUrl']);
        $this->assertSame('page_new', $items['page_new']['route']);
        $this->assertSame('pages/new', $items['page_new']['path']);
        $this->assertTrue($items['page_new']['shortcut']);
        $this->assertFalse($items['page_new']['hidden']);
        $this->assertSame(1, $items['comment']['badge']);
        $this->assertSame(1, $items['comment_moderate']['badge']);
        $this->assertNull($items['comment_index']['badge']);
        $this->assertArrayNotHasKey('page_pending', $items);
    }

    /**
     * « À valider » apparaît avec la validation des pages, son badge compte les pages en attente pour un administrateur
     * @return void
     */
    public function testPagePending(): void
    {
        $this->container->get(OptionSystemService::class)->saveValueByKee(OptionSystem::OS_PAGE_VALIDATION->value, '1');
        $this->createPage(customData: ['validationStatus' => PageValidationStatus::PENDING->value]);
        $admin = $this->adminSessionHeaders($this->createUserAdmin(['disabled' => false, 'anonymous' => false]));
        $contributor = $this->adminSessionHeaders(
            $this->createUserContributeur(['disabled' => false, 'anonymous' => false]),
        );

        $items = array_column(
            $this->decode($this->requestV2('GET', '/admin/menu_items', headers: $admin))['member'],
            null,
            'id',
        );
        $this->assertFalse($items['page_pending']['hidden']);
        $this->assertSame('pages?validation=pending', $items['page_pending']['path']);
        $this->assertSame(1, $items['page_pending']['badge']);
        $this->assertSame(1, $items['page']['badge']);

        $items = array_column(
            $this->decode($this->requestV2('GET', '/admin/menu_items', headers: $contributor))['member'],
            null,
            'id',
        );
        $this->assertFalse($items['page_pending']['hidden']);
        $this->assertNull($items['page_pending']['badge']);
    }

    /**
     * Les entrées des tokens mènent à la liste de l'application avec le type, une entrée invisible n'est pas lisible
     * @return void
     */
    public function testItem(): void
    {
        $admin = $this->adminSessionHeaders($this->createUserAdmin(['disabled' => false, 'anonymous' => false]));
        $contributor = $this->adminSessionHeaders(
            $this->createUserContributeur(['disabled' => false, 'anonymous' => false]),
        );
        $response = $this->requestV2('GET', '/admin/menu_items/api_token_public', headers: $admin);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminMenuItem::class);
        $item = $this->decode($response);
        $this->assertSame(
            ['api_token_index', 'api-tokens?scope=public', null],
            [$item['route'], $item['path'], $item['legacyUrl']],
        );
        $this->assertProblem($this->requestV2('GET', '/admin/menu_items/user', headers: $admin), 404);
        $this->assertProblem($this->requestV2('GET', '/admin/menu_items/api_token_public', headers: $contributor), 404);
    }
}
