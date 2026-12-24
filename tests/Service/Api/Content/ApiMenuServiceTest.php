<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test du service ApiMenuService
 */

namespace App\Tests\Service\Api\Content;

use App\Service\Api\Content\ApiMenuService;
use App\Tests\AppWebTestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiMenuServiceTest extends AppWebTestCase
{
    /**
     * @var ApiMenuService
     */
    private ApiMenuService $apiMenuService;

    public function setUp(): void
    {
        parent::setUp();
        $this->apiMenuService = $this->container->get(ApiMenuService::class);
    }

    /**
     * Test méthode findActiveMenu() : menu actif seulement
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testFindActiveMenu(): void
    {
        $active = $this->createMenu(customData: ['disabled' => false]);
        $disabled = $this->createMenu(customData: ['disabled' => true]);

        $this->assertEquals($active->getId(), $this->apiMenuService->findActiveMenu($active->getId())?->getId());
        $this->assertNull($this->apiMenuService->findActiveMenu($disabled->getId()));
        $this->assertNull($this->apiMenuService->findActiveMenu(999999));
    }
}
