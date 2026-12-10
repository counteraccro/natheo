<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de /admin/api_tokens et /admin/api_token_regenerations
 */

namespace App\Tests\Api\V2\Admin\System\ApiToken;

use App\Api\V2\Resource\Admin\System\ApiToken\AdminApiToken;
use App\Api\V2\Resource\Admin\System\ApiToken\AdminApiTokenRegeneration;
use App\Entity\Admin\System\ActionLog;
use App\Entity\Admin\System\ApiToken;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;
use App\Service\Global\Token\TokenHasher;
use App\Tests\Api\V2\AppApiV2TestCase;
use Doctrine\DBAL\Connection;

class AdminApiTokenTest extends AppApiV2TestCase
{
    /**
     * Collection par type, rôle en slug, expiration, sans token interne ni valeur
     * @return void
     */
    public function testCollection(): void
    {
        $headers = $this->adminHeaders();
        $read = $this->createApiToken([
            'name' => 'Lecture zeta',
            'roles' => ['ROLE_READ_API'],
            'scope' => ApiTokenScope::PUBLIC,
            'disabled' => false,
            'expiresAt' => new \DateTimeImmutable('-1 day'),
        ]);
        $backOffice = $this->createApiToken([
            'name' => 'Tablette zeta',
            'roles' => [],
            'scope' => ApiTokenScope::BACK_OFFICE,
            'disabled' => true,
        ]);
        $internal = $this->createApiToken(['name' => 'Interne zeta', 'internal' => true, 'disabled' => false]);

        $response = $this->requestV2('GET', '/admin/api_tokens?search=zeta', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminApiToken::class);
        $items = array_column($this->decode($response)['member'], null, 'id');
        $this->assertArrayNotHasKey($internal->getId(), $items);
        $this->assertSame(
            ['public', 'read', true, false],
            [
                $items[$read->getId()]['scope'],
                $items[$read->getId()]['role'],
                $items[$read->getId()]['expired'],
                $items[$read->getId()]['disabled'],
            ],
        );
        $this->assertArrayNotHasKey('token', $items[$read->getId()]);
        $this->assertSame(
            ['back_office', null],
            [$items[$backOffice->getId()]['scope'], $items[$backOffice->getId()]['role']],
        );

        $this->assertSame(
            [$backOffice->getId()],
            $this->ids('/admin/api_tokens?search=zeta&scope=back_office', $headers),
        );
        $this->assertSame([$read->getId()], $this->ids('/admin/api_tokens?search=zeta&status=enabled', $headers));
        $this->assertSame(
            [$read->getId(), $backOffice->getId()],
            $this->ids('/admin/api_tokens?search=zeta&order[name]=asc', $headers),
        );
        $this->assertProblem($this->requestV2('GET', '/admin/api_tokens?scope=interne', headers: $headers), 422);
        $this->assertProblem(
            $this->requestV2('GET', '/admin/api_tokens/' . $internal->getId(), headers: $headers),
            404,
        );
    }

    /**
     * Création : valeur rendue une fois, hash enregistré, rôle seulement pour un token public
     * @return void
     */
    public function testPost(): void
    {
        $headers = $this->adminHeaders();
        $tomorrow = (new \DateTimeImmutable('+1 day'))->format('Y-m-d');

        $response = $this->requestV2(
            'POST',
            '/admin/api_tokens',
            body: ['name' => ' Intranet ', 'scope' => 'public', 'role' => 'write', 'expiresAt' => $tomorrow],
            headers: $headers,
        );
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminApiToken::class);
        $content = $this->decode($response);
        $this->assertSame(['Intranet', 'public', 'write'], [$content['name'], $content['scope'], $content['role']]);
        $this->assertStringStartsWith($tomorrow . 'T23:59:59', (string) $content['expiresAt']);
        $this->assertNotEmpty($content['token']);
        $this->assertSame(
            ['edit' => true, 'disable' => true, 'delete' => true],
            array_intersect_key($content['permissions'], ['edit' => 1, 'disable' => 1, 'delete' => 1]),
        );
        $apiToken = $this->em->getRepository(ApiToken::class)->find($content['id']);
        $this->assertSame(TokenHasher::hash($content['token']), $apiToken->getToken());
        $this->assertContains('ROLE_WRITE_API', $apiToken->getRoles());
        $this->assertArrayNotHasKey(
            'token',
            $this->decode($this->requestV2('GET', '/admin/api_tokens/' . $content['id'], headers: $headers)),
        );

        $content = $this->decode(
            $this->requestV2(
                'POST',
                '/admin/api_tokens',
                body: ['name' => 'Tablette', 'scope' => 'back_office'],
                headers: $headers,
            ),
        );
        $this->assertSame(['back_office', null], [$content['scope'], $content['role']]);
        $backOfficeId = (string) $content['id'];

        foreach (
            [
                [['name' => '', 'scope' => 'public', 'role' => 'read'], 'name'],
                [['name' => 'A', 'scope' => 'interne'], 'scope'],
                [['name' => 'A', 'scope' => 'public'], 'role'],
                [['name' => 'A', 'scope' => 'back_office', 'role' => 'read'], 'role'],
                [['name' => 'A', 'scope' => 'public', 'role' => 'read', 'expiresAt' => '2020-01-01'], 'expiresAt'],
                [['name' => 'A', 'scope' => 'public', 'role' => 'read', 'expiresAt' => '31/12/2099'], 'expiresAt'],
            ]
            as [$body, $path]
        ) {
            $problem = $this->assertProblem(
                $this->requestV2('POST', '/admin/api_tokens', body: $body, headers: $headers),
                422,
            );
            $this->assertSame($path, $problem['violations'][0]['propertyPath'], json_encode($body));
        }
        $this->assertSame(
            [['create', (string) $apiToken->getId(), 'Intranet'], ['create', $backOfficeId, 'Tablette']],
            $this->logs(),
        );
    }

    /**
     * Modification : type gardé, expiration retirée par une valeur vide, statut tracé disable
     * @return void
     */
    public function testPatch(): void
    {
        $headers = $this->adminHeaders();
        $apiToken = $this->createApiToken([
            'name' => 'Mobile',
            'roles' => ['ROLE_READ_API'],
            'scope' => ApiTokenScope::PUBLIC,
            'disabled' => false,
            'expiresAt' => new \DateTimeImmutable('+10 days'),
        ]);
        $path = '/admin/api_tokens/' . $apiToken->getId();

        $content = $this->decode(
            $this->requestV2(
                'PATCH',
                $path,
                body: ['role' => 'admin', 'expiresAt' => '', 'comment' => ''],
                headers: $headers,
            ),
        );
        $this->assertSame(
            ['admin', null, null, 'public'],
            [$content['role'], $content['expiresAt'], $content['comment'], $content['scope']],
        );
        $this->assertTrue(
            $this->decode($this->requestV2('PATCH', $path, body: ['disabled' => true], headers: $headers))['disabled'],
        );

        $backOffice = $this->createApiToken([
            'name' => 'BO',
            'roles' => [],
            'scope' => ApiTokenScope::BACK_OFFICE,
            'disabled' => false,
        ]);
        $problem = $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/api_tokens/' . $backOffice->getId(),
                body: ['role' => 'read'],
                headers: $headers,
            ),
            422,
        );
        $this->assertSame('role', $problem['violations'][0]['propertyPath']);

        $expiresAt = new \DateTimeImmutable('-3 days 23:59:59');
        $expired = $this->createApiToken([
            'name' => 'Ancien',
            'roles' => ['ROLE_READ_API'],
            'scope' => ApiTokenScope::PUBLIC,
            'disabled' => false,
            'expiresAt' => $expiresAt,
        ]);
        $expiredPath = '/admin/api_tokens/' . $expired->getId();
        $content = $this->decode(
            $this->requestV2(
                'PATCH',
                $expiredPath,
                body: ['name' => 'Ancien script', 'expiresAt' => $expiresAt->format('Y-m-d')],
                headers: $headers,
            ),
        );
        $this->assertSame(
            ['Ancien script', $expiresAt->format(\DateTimeInterface::ATOM), true],
            [$content['name'], $content['expiresAt'], $content['expired']],
        );
        $problem = $this->assertProblem(
            $this->requestV2(
                'PATCH',
                $expiredPath,
                body: ['expiresAt' => $expiresAt->modify('-1 day')->format('Y-m-d')],
                headers: $headers,
            ),
            422,
        );
        $this->assertSame('expiresAt', $problem['violations'][0]['propertyPath']);
        $id = (string) $apiToken->getId();
        $this->assertSame(
            [
                ['update', $id, 'Mobile'],
                ['disable', $id, 'Mobile'],
                ['update', (string) $expired->getId(), 'Ancien script'],
            ],
            $this->logs(),
        );
    }

    /**
     * Suppression et régénération : nouvelle valeur rendue une fois, dernière utilisation effacée
     * @return void
     */
    public function testDeleteAndRegenerate(): void
    {
        $headers = $this->adminHeaders();
        $apiToken = $this->createApiToken([
            'name' => 'Script',
            'roles' => ['ROLE_READ_API'],
            'scope' => ApiTokenScope::PUBLIC,
            'disabled' => false,
            'lastUsedAt' => new \DateTimeImmutable('-1 hour'),
        ]);
        $id = (int) $apiToken->getId();

        $response = $this->requestV2(
            'POST',
            '/admin/api_token_regenerations',
            body: ['apiToken' => '/api/v2/admin/api_tokens/' . $id],
            headers: $headers,
        );
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminApiTokenRegeneration::class);
        $content = $this->decode($response);
        $this->em->clear();
        $reloaded = $this->em->find(ApiToken::class, $id);
        $this->assertSame(TokenHasher::hash($content['token']), $reloaded->getToken());
        $this->assertNull($reloaded->getLastUsedAt());

        $this->assertEquals(
            204,
            $this->requestV2('DELETE', '/admin/api_tokens/' . $id, headers: $headers)->getStatusCode(),
        );
        $this->assertNull($this->em->find(ApiToken::class, $id));
        $this->assertSame([['regenerate', (string) $id, 'Script'], ['delete', (string) $id, 'Script']], $this->logs());
        $this->assertProblem(
            $this->requestV2(
                'POST',
                '/admin/api_token_regenerations',
                body: ['apiToken' => '/api/v2/admin/api_tokens/' . $id],
                headers: $headers,
            ),
            404,
        );
    }

    /**
     * Réservé au module des tokens : 403 pour un contributeur ; requête SQL exécutable sans le hash des valeurs
     * @return void
     */
    public function testAccessAndSql(): void
    {
        $contributor = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $this->assertEquals(
            403,
            $this->requestV2(
                'GET',
                '/admin/api_tokens',
                headers: $this->adminSessionHeaders($contributor),
            )->getStatusCode(),
        );

        $superAdmin = $this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]);
        $headers = $this->adminSessionHeaders($superAdmin);
        $this->createApiToken([
            'name' => "L'été 100% a_b",
            'roles' => ['ROLE_READ_API'],
            'scope' => ApiTokenScope::PUBLIC,
            'disabled' => false,
        ]);
        $connection = $this->container->get(Connection::class);
        foreach (
            [
                '/admin/api_tokens?sql=true&search=' . rawurlencode("L'ÉTÉ 100% A_B"),
                '/admin/api_tokens?sql=true&scope=back_office&status=enabled&order[lastUsedAt]=desc',
            ]
            as $path
        ) {
            $content = $this->decode($this->requestV2('GET', $path, headers: $headers));
            $this->assertNotSame([], $content['member'], $path);
            $this->assertStringNotContainsString('token_', $content['sql'], $path);
            $rows = $connection->executeQuery($content['sql'])->fetchAllAssociative();
            $this->assertSame(
                array_column($content['member'], 'id'),
                array_map(fn(array $row) => (int) reset($row), $rows),
                $path . "\n" . $content['sql'],
            );
        }
    }

    /**
     * En-têtes d'une session back-office d'un nouvel administrateur
     * @return array<string, string>
     */
    private function adminHeaders(): array
    {
        return $this->adminSessionHeaders($this->createUserAdmin(['disabled' => false, 'anonymous' => false]));
    }

    /**
     * @return array<int, array{0: string|null, 1: string|null, 2: string|null}>
     */
    private function logs(): array
    {
        return array_map(
            fn(ActionLog $log) => [$log->getAction(), $log->getResourceId(), $log->getLabel()],
            $this->em->getRepository(ActionLog::class)->findBy(['module' => 'api_token'], ['id' => 'ASC']),
        );
    }

    /**
     * @param string $path
     * @param array $headers
     * @return int[]
     */
    private function ids(string $path, array $headers): array
    {
        $response = $this->requestV2('GET', $path, headers: $headers);
        $this->assertEquals(200, $response->getStatusCode(), $path);
        return array_column($this->decode($response)['member'], 'id');
    }
}
