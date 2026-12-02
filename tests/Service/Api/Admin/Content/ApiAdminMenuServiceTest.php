<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de ApiAdminMenuService
 */

namespace App\Tests\Service\Api\Admin\Content;

use App\Service\Api\Admin\Content\Menu\ApiAdminMenuService;
use App\Tests\AppWebTestCase;

class ApiAdminMenuServiceTest extends AppWebTestCase
{
    private ApiAdminMenuService $menuService;

    public function setUp(): void
    {
        parent::setUp();
        $this->menuService = $this->container->get(ApiAdminMenuService::class);
    }

    /**
     * Liens externes autorisés et refusés
     * @return void
     */
    public function testIsAllowedExternalLink(): void
    {
        foreach (
            ['', '#', 'http://natheo.fr', 'HTTPS://natheo.fr/page', 'mailto:a@b.fr', 'tel:+33100000000', '/page']
            as $link
        ) {
            $this->assertTrue($this->menuService->isAllowedExternalLink($link), $link);
        }
        foreach (
            ['javascript:alert(1)', ' JavaScript:alert(1)', 'data:text/html,x', '//evil.fr', 'natheo.fr']
            as $link
        ) {
            $this->assertFalse($this->menuService->isAllowedExternalLink($link), $link);
        }
    }
}
