<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET /admin/users
 */

namespace App\Tests\Api\V2\Admin\System\User;

use App\Api\V2\Resource\Admin\System\User\AdminUser;
use App\Entity\Admin\System\User;
use App\Enum\Admin\System\User\UserDataKey;
use Doctrine\DBAL\Connection;

class AdminUserGetCollectionTest extends AdminUserTestCase
{
    /**
     * Rôle en slug, adresse masquée d'un compte anonymisé, dernière connexion et droits du super administrateur
     * @return void
     */
    public function testCollection(): void
    {
        $headers = $this->superAdminHeaders($me);
        $founder = $this->createUserFounder(['login' => 'fondateur', 'avatar' => 'avatar-1.png']);
        $contributor = $this->createUserContributeur(['login' => 'redaction']);
        $this->createUserData($contributor, ['key' => UserDataKey::LAST_CONNEXION->value, 'value' => '1765270800']);
        $anonymous = $this->createUser(['anonymous' => true, 'disabled' => true]);

        $response = $this->requestV2('GET', '/admin/users?order[id]=asc', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminUser::class);
        $content = $this->decode($response);
        $this->assertArrayNotHasKey('sql', $content);
        $items = array_column($content['member'], null, 'id');

        $item = $items[$contributor->getId()];
        $this->assertSame(
            ['redaction', 'contributor', false, $contributor->getEmail()],
            [$item['login'], $item['role'], $item['disabled'], $item['email']],
        );
        $this->assertSame(
            (new \DateTimeImmutable('@1765270800'))
                ->setTimezone(new \DateTimeZone(date_default_timezone_get()))
                ->format(\DateTimeInterface::ATOM),
            $item['lastLoginAt'],
        );
        unset($item['permissions']['@type']);
        $this->assertSame(
            ['edit' => true, 'disable' => true, 'delete' => true, 'impersonate' => true, 'resetPassword' => true],
            $item['permissions'],
        );
        $this->assertArrayNotHasKey('password', $item);

        $this->assertSame('super_admin', $items[$founder->getId()]['role']);
        $this->assertTrue($items[$founder->getId()]['founder']);
        $this->assertStringEndsWith('/avatar-1.png', (string) $items[$founder->getId()]['avatar']);
        $this->assertFalse($items[$founder->getId()]['permissions']['edit']);
        $this->assertFalse($items[$me->getId()]['permissions']['edit']);
        $this->assertNull($items[$anonymous->getId()]['email']);
        $this->assertNull($items[$anonymous->getId()]['lastLoginAt']);
        $this->assertFalse($items[$anonymous->getId()]['permissions']['edit']);
    }

    /**
     * Recherche, statut, rôle, tri par dernière connexion et pagination
     * @return void
     */
    public function testFilters(): void
    {
        $headers = $this->superAdminHeaders($me);
        $names = ['firstname' => 'Prénom', 'lastname' => 'Nom'];
        $alice = $this->createUserContributeur(['login' => 'alice', 'email' => 'alice@exemple.fr', ...$names]);
        $bob = $this->createUserAdmin([
            'login' => 'bob',
            'email' => 'bob@exemple.fr',
            ...$names,
            'firstname' => 'Robert',
            'disabled' => true,
        ]);
        $chloe = $this->createUser([
            'login' => 'chloe',
            'email' => 'chloe@exemple.fr',
            ...$names,
            'lastname' => 'Quillon',
        ]);
        $this->createUserData($alice, ['key' => UserDataKey::LAST_CONNEXION->value, 'value' => '1765000000']);
        $this->createUserData($chloe, ['key' => UserDataKey::LAST_CONNEXION->value, 'value' => '1765100000']);

        $this->assertSame([$alice->getId()], $this->ids('/admin/users?search=ALICE@', $headers));
        $this->assertSame([$bob->getId()], $this->ids('/admin/users?search=robert', $headers));
        $this->assertSame([$chloe->getId()], $this->ids('/admin/users?search=quillo', $headers));
        $this->assertSame([$bob->getId()], $this->ids('/admin/users?status=disabled', $headers));
        $this->assertSame([$alice->getId()], $this->ids('/admin/users?role=contributor', $headers));
        $this->assertSame([$bob->getId()], $this->ids('/admin/users?role=admin', $headers));
        $this->assertSame(
            [$alice->getId(), $chloe->getId()],
            array_values(
                array_intersect($this->ids('/admin/users?order[lastLoginAt]=asc', $headers), [
                    $alice->getId(),
                    $chloe->getId(),
                ]),
            ),
        );
        $this->assertSame(
            [$alice->getId(), $bob->getId(), $chloe->getId()],
            array_values(
                array_intersect($this->ids('/admin/users?order[login]=asc', $headers), [
                    $alice->getId(),
                    $bob->getId(),
                    $chloe->getId(),
                ]),
            ),
        );
        $page = $this->decode($this->requestV2('GET', '/admin/users?itemsPerPage=2&page=2', headers: $headers));
        $this->assertSame(4, $page['totalItems']);
        $this->assertCount(2, $page['member']);
        $this->assertProblem($this->requestV2('GET', '/admin/users?role=ROLE_ADMIN', headers: $headers), 422);
        $this->assertProblem($this->requestV2('GET', '/admin/users?order[login]=haut', headers: $headers), 422);
    }

    /**
     * Réservé au module des utilisateurs : 403 pour un administrateur
     * @return void
     */
    public function testAccess(): void
    {
        $user = $this->createUserAdmin(['disabled' => false, 'anonymous' => false]);
        $response = $this->requestV2('GET', '/admin/users', headers: $this->adminSessionHeaders($user));
        $this->assertEquals(403, $response->getStatusCode());
    }

    /**
     * La requête SQL renvoyée au super administrateur s'exécute sur la base, ne lit pas le mot de passe et rend les
     * mêmes comptes, dans le même ordre, que la réponse
     * @return void
     */
    public function testSqlQuery(): void
    {
        $headers = $this->superAdminHeaders($me);
        $user = $this->createUserContributeur(['login' => "l'été 100% a_b"]);
        $this->createUserData($user, ['key' => UserDataKey::LAST_CONNEXION->value, 'value' => '1765000000']);
        $this->createUserAdmin(['login' => 'autre', 'disabled' => true]);
        $connection = $this->container->get(Connection::class);

        foreach (
            [
                '/admin/users?sql=true',
                '/admin/users?sql=true&search=' . rawurlencode("L'ÉTÉ 100% A_B") . '&order[lastLoginAt]=desc',
                '/admin/users?sql=true&status=disabled&role=admin&order[login]=asc',
                '/admin/users?sql=true&itemsPerPage=1&page=2&order[email]=asc',
            ]
            as $path
        ) {
            $response = $this->requestV2('GET', $path, headers: $headers);
            $this->assertEquals(200, $response->getStatusCode(), $path);
            $content = $this->decode($response);
            $this->assertNotSame([], $content['member'], $path);
            $this->assertStringNotContainsString('password', $content['sql'], $path);
            $rows = $connection->executeQuery($content['sql'])->fetchAllAssociative();
            $this->assertSame(
                array_column($content['member'], 'id'),
                array_map(fn(array $row) => (int) reset($row), $rows),
                $path . "\n" . $content['sql'],
            );
        }
    }

    /**
     * Identifiants des comptes d'une collection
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
