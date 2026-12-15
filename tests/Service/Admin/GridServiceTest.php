<?php

declare(strict_types=1);

namespace App\Tests\Service\Admin;

use App\Service\Admin\GridService;
use App\Tests\AppWebTestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class GridServiceTest extends AppWebTestCase
{
    private GridService $gridService;

    public function setUp(): void
    {
        parent::setUp();
        $this->gridService = $this->container->get(GridService::class);
    }

    /**
     * Test méthode renderRole()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testRenderRole(): void
    {
        $result = $this->gridService->renderRole('ROLE_USER');
        $this->assertIsString($result);
        $this->assertStringContainsString($this->translator->trans('global.role.user', domain: 'global'), $result);

        $result = $this->gridService->renderRole('ROLE_CONTRIBUTEUR');
        $this->assertIsString($result);
        $this->assertStringContainsString(
            $this->translator->trans('global.role.contributor', domain: 'global'),
            $result,
        );

        $result = $this->gridService->renderRole('ROLE_ADMIN');
        $this->assertIsString($result);
        $this->assertStringContainsString($this->translator->trans('global.role.admin', domain: 'global'), $result);

        $result = $this->gridService->renderRole('ROLE_SUPER_ADMIN');
        $this->assertIsString($result);
        $this->assertStringContainsString(
            $this->translator->trans('global.role.super_admin', domain: 'global'),
            $result,
        );
    }
}
