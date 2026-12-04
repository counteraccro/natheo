<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test ApiTokenService
 */
namespace App\Tests\Service\Admin\System;

use App\Entity\Admin\System\ApiToken;
use App\Service\Admin\System\ApiTokenService;
use App\Tests\AppWebTestCase;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use App\Service\Global\Token\TokenHasher;
use App\Enum\Admin\System\ApiToken\ApiTokenRole;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;

class ApiTokenServiceTest extends AppWebTestCase
{
    /**
     * @var ApiTokenService|mixed|object|Container|null
     */
    private ApiTokenService $apiTokenService;

    public function setUp(): void
    {
        parent::setUp();
        $this->apiTokenService = $this->container->get(ApiTokenService::class);

        // Le jeton CSRF des actions du grid est stocké en session
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        $this->container->get(RequestStack::class)->push($request);
    }

    /**
     * Test méthode getAllPaginate()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetAllPaginate(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->createApiToken();
        }

        $this->createApiToken(['internal' => true, 'scope' => ApiTokenScope::BACK_OFFICE]);

        $result = $this->apiTokenService->getAllPaginate(1, 5, []);
        $this->assertInstanceOf(Paginator::class, $result);
        $this->assertEquals(5, $result->getIterator()->count());
        $this->assertEquals(10, $result->count());
    }

    /**
     * Test méthode getAllFormatToGrid()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetAllFormatToGrid(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $token = $this->createApiToken();
        }
        $result = $this->apiTokenService->getAllFormatToGrid(1, 5, []);
        $this->assertArrayHasKey('nb', $result);
        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('column', $result);
        $this->assertArrayHasKey('sql', $result);
        $this->assertArrayHasKey('translate', $result);
        $this->assertEquals(10, $result['nb']);
        $this->assertCount(5, $result['data']);

        $result = $this->apiTokenService->getAllFormatToGrid(1, 5, ['search' => $token->getName()]);
        $this->assertCount(1, $result['data']);
    }

    /**
     * test méthode generateToken()
     * @return void
     */
    public function testGenerateToken(): void
    {
        $string = $this->apiTokenService->generateToken();
        $this->assertNotEmpty($string);
        $this->assertIsString($string);
    }

    /**
     * test méthode getRolesApi()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetRolesApi(): void
    {
        $result = $this->apiTokenService->getRolesApi();
        $this->assertIsArray($result);
        $this->assertArrayHasKey(ApiTokenRole::READ->value, $result);
        $this->assertArrayHasKey(ApiTokenRole::WRITE->value, $result);
        $this->assertArrayHasKey(ApiTokenRole::ADMIN->value, $result);
    }

    /**
     * Test de la méthode getScopes()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testGetScopes(): void
    {
        $result = $this->apiTokenService->getScopes();
        $this->assertSame(array_column(ApiTokenScope::cases(), 'value'), array_keys($result));
        $this->assertEquals(
            $this->translator->trans('api_token.scope.back_office', domain: 'api_token'),
            $result[ApiTokenScope::BACK_OFFICE->value],
        );
    }

    /**
     * Test createApiToken()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testCreateApiToken(): void
    {
        $data = [
            'name' => 'test',
            'roles' => ['ROLE_SUPER_ADMIN', ApiTokenRole::WRITE->value],
            'comment' => 'test comment',
            'token' => 'un-token',
            'expiresAt' => '2099-01-15',
        ];
        $result = $this->apiTokenService->createApiToken($data);
        $apiToken = $result['apiToken'];
        $this->assertInstanceOf(ApiToken::class, $apiToken);
        $this->assertIsInt($apiToken->getId());

        $apiToken = $this->apiTokenService->findOneById(ApiToken::class, $apiToken->getId());
        $this->assertEquals($data['name'], $apiToken->getName());
        $this->assertEquals($data['comment'], $apiToken->getComment());
        $this->assertFalse($apiToken->isDisabled());
        $this->assertEquals(TokenHasher::hash($result['token']), $apiToken->getToken());
        $this->assertNotEquals(TokenHasher::hash($data['token']), $apiToken->getToken());
        $this->assertEquals([ApiTokenRole::WRITE->value, ApiTokenRole::READ->value], $apiToken->getRoles());
        $this->assertEquals('2099-01-15 23:59:59', $apiToken->getExpiresAt()->format('Y-m-d H:i:s'));
        $this->assertSame(ApiTokenScope::PUBLIC, $apiToken->getScope());
        $this->assertFalse($apiToken->isInternal());

        $result = $this->apiTokenService->createApiToken([
            'name' => 'back-office',
            'roles' => [ApiTokenRole::ADMIN->value],
            'scope' => ApiTokenScope::BACK_OFFICE->value,
            'internal' => true,
        ]);
        $this->assertSame(ApiTokenScope::BACK_OFFICE, $result['apiToken']->getScope());
        $this->assertFalse($result['apiToken']->isInternal());
        $this->assertSame([ApiTokenRole::READ->value], $result['apiToken']->getRoles(), 'Aucun rôle enregistré');

        $result = $this->apiTokenService->createApiToken(['name' => 'sans role', 'roles' => ['ROLE_INCONNU']]);
        $this->assertEquals([ApiTokenRole::READ->value], $result['apiToken']->getRoles());
        $this->assertNull($result['apiToken']->getExpiresAt());
    }

    /**
     * Test updateApiToken()
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testUpdateApiToken(): void
    {
        $apiToken = $this->createApiToken(['disabled' => true, 'scope' => ApiTokenScope::BACK_OFFICE]);
        $hash = $apiToken->getToken();

        $this->apiTokenService->updateApiToken($apiToken, [
            'name' => 'edit',
            'roles' => [ApiTokenRole::ADMIN->value],
            'comment' => 'edit comment',
            'token' => 'un-token-edit',
            'expiresAt' => 'date-invalide',
        ]);

        $apiToken = $this->apiTokenService->findOneById(ApiToken::class, $apiToken->getId());
        $this->assertEquals('edit', $apiToken->getName());
        $this->assertEquals($hash, $apiToken->getToken());
        $this->assertTrue($apiToken->isDisabled());
        $this->assertNull($apiToken->getExpiresAt());
        $this->assertSame(ApiTokenScope::BACK_OFFICE, $apiToken->getScope(), 'Type absent : type conservé');
        $this->assertNotContains(ApiTokenRole::ADMIN->value, $apiToken->getRoles(), 'Token back-office sans rôle');

        $this->apiTokenService->updateApiToken($apiToken, ['name' => 'edit', 'scope' => 'inconnu']);
        $this->assertSame(ApiTokenScope::BACK_OFFICE, $apiToken->getScope());
        $this->apiTokenService->updateApiToken($apiToken, [
            'name' => 'edit',
            'scope' => 'public',
            'roles' => [ApiTokenRole::ADMIN->value],
        ]);
        $this->assertSame(ApiTokenScope::PUBLIC, $apiToken->getScope());
        $this->assertContains(ApiTokenRole::ADMIN->value, $apiToken->getRoles());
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
     * Test getApiTokenFormData()
     * @return void
     */
    public function testGetApiTokenFormData(): void
    {
        $apiToken = $this->createApiToken([
            'roles' => [ApiTokenRole::WRITE->value],
            'expiresAt' => new \DateTimeImmutable('2099-06-01 23:59:59'),
        ]);
        $result = $this->apiTokenService->getApiTokenFormData($apiToken);
        $this->assertArrayNotHasKey('token', $result);
        $this->assertEquals($apiToken->getId(), $result['id']);
        $this->assertEquals([ApiTokenRole::WRITE->value], $result['roles']);
        $this->assertEquals('2099-06-01', $result['expiresAt']);
        $this->assertEquals(ApiTokenScope::PUBLIC->value, $result['scope']);
        $this->assertNull($result['lastUsedAt']);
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
