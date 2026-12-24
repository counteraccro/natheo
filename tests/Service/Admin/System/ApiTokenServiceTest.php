<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Test ApiTokenService
 */
namespace App\Tests\Service\Admin\System;

use App\Enum\Admin\System\ApiToken\ApiTokenScope;
use App\Service\Admin\System\ApiTokenService;
use App\Service\Global\Token\TokenHasher;
use App\Tests\AppWebTestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiTokenServiceTest extends AppWebTestCase
{
    private ApiTokenService $apiTokenService;

    public function setUp(): void
    {
        parent::setUp();
        $this->apiTokenService = $this->container->get(ApiTokenService::class);
    }

    /**
     * Test regenerateToken()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testRegenerateToken(): void
    {
        $apiToken = $this->createApiToken(['lastUsedAt' => new \DateTimeImmutable()]);
        $hash = $apiToken->getToken();

        $token = $this->apiTokenService->regenerateToken($apiToken);
        $this->assertNotEmpty($token);
        $this->assertNotEquals($hash, $apiToken->getToken());
        $this->assertEquals(TokenHasher::hash($token), $apiToken->getToken());
        $this->assertNull($apiToken->getLastUsedAt());
    }

    /**
     * Token interne créé une seule fois quand il manque, puis relu
     * @return void
     */
    public function testGetInternalBackOfficeToken(): void
    {
        $apiToken = $this->apiTokenService->getInternalBackOfficeToken();
        $this->assertNotNull($apiToken->getId());
        $this->assertTrue($apiToken->isInternal());
        $this->assertSame(ApiTokenScope::BACK_OFFICE, $apiToken->getScope());
        $this->assertFalse($apiToken->isDisabled());
        $this->assertSame($apiToken, $this->apiTokenService->getInternalBackOfficeToken());
    }
}
