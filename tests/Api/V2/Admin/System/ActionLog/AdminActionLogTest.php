<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de /admin/action_logs et /admin/action_log_filter_values
 */

namespace App\Tests\Api\V2\Admin\System\ActionLog;

use App\Api\V2\Resource\Admin\System\ActionLog\AdminActionLog;
use App\Api\V2\Resource\Admin\System\ActionLog\AdminActionLogFilterValues;
use App\Entity\Admin\System\ActionLog;
use App\Entity\Admin\System\User;
use App\Tests\Api\V2\AppApiV2TestCase;
use Symfony\Component\HttpFoundation\Response;

class AdminActionLogTest extends AppApiV2TestCase
{
    private array $headers;

    private User $louise;

    private User $marc;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->louise = $this->createUserSuperAdmin(['login' => 'louise', 'disabled' => false]);
        $this->marc = $this->createUserAdmin(['login' => 'marc', 'disabled' => false]);
        $this->headers = $this->adminSessionHeaders($this->louise);
    }

    /**
     * Liste de la plus récente à la plus ancienne, auteurs en scalaires, champs modifiés
     * @return void
     */
    public function testGetCollection(): void
    {
        $this->createLogs();
        $response = $this->get('/admin/action_logs');
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminActionLog::class);
        $content = $this->decode($response);
        $this->assertSame(4, $content['totalItems']);
        $this->assertSame(['Accueil', 'Symfony', 'Symfony', 'Vue'], array_column($content['member'], 'label'));

        $first = $content['member'][0];
        $this->assertSame(['marc', 'louise'], [$first['user']['login'], $first['impersonator']['login']]);
        $this->assertSame(
            ['page', 'delete', 'AdminPage', '12'],
            [$first['module'], $first['action'], $first['resource'], $first['resourceId']],
        );
        $this->assertSame('2026-03-04T09:30:00+00:00', $first['createdAt']);
        $this->assertSame(['color', 'translations.en.label'], $content['member'][1]['changes']);
        $this->assertNull($content['member'][2]['changes']);
        $this->assertNull($content['member'][3]['user']);
    }

    /**
     * Filtres : recherche, compte, module, action, élément suivi, période
     * @return void
     */
    public function testFilters(): void
    {
        $this->createLogs();
        $labels = fn(string $query) => array_column(
            $this->decode($this->get('/admin/action_logs?' . $query))['member'],
            'label',
        );

        $this->assertSame(['Symfony', 'Symfony'], $labels('search=SYMF'));
        $this->assertSame(['Accueil'], $labels('search=12'));
        $this->assertSame(['Accueil'], $labels('user=' . $this->marc->getId()));
        $this->assertSame(['Symfony', 'Symfony', 'Vue'], $labels('module=tag'));
        $this->assertSame(['Symfony', 'Vue'], $labels('module=tag&action=update'));
        $this->assertSame(['Symfony', 'Symfony'], $labels('resource=AdminTag&resourceId=3'));
        $this->assertSame(['Symfony', 'Symfony'], $labels('from=2026-03-02&to=2026-03-03'));
        $this->assertSame(['Accueil'], $labels('from=2026-03-04'));
        $this->assertSame(['Vue'], $labels('to=2026-03-01'));
        $this->assertSame([], $labels('module=menu'));

        $this->assertProblem($this->get('/admin/action_logs?from=hier'), 422);
        $this->assertProblem($this->get('/admin/action_logs?module=tag%20OR%201'), 422);
        $this->assertProblem($this->get('/admin/action_logs?module=tag%0A'), 422);
        $this->assertProblem($this->get('/admin/action_logs?user=0'), 422);
    }

    /**
     * Une action ; 404 pour une action absente
     * @return void
     */
    public function testGet(): void
    {
        $log = $this->createActionLog([
            'user' => $this->louise,
            'changes' => ['color'],
            'createdAt' => new \DateTimeImmutable('2026-03-02T10:00:00+00:00'),
        ]);
        $response = $this->get('/admin/action_logs/' . $log->getId());
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminActionLog::class);
        $content = $this->decode($response);
        $this->assertSame(
            [$log->getId(), 'louise', ['color'], '127.0.0.1'],
            [$content['id'], $content['user']['login'], $content['changes'], $content['ip']],
        );

        $this->assertProblem($this->get('/admin/action_logs/999999'), 404);
    }

    /**
     * Valeurs des filtres : comptes existants, modules et actions présents
     * @return void
     */
    public function testFilterValues(): void
    {
        $this->createLogs();
        $response = $this->get('/admin/action_log_filter_values');
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminActionLogFilterValues::class);
        $content = $this->decode($response);
        $this->assertSame(['louise', 'marc'], array_column($content['users'], 'login'));
        $this->assertSame(['page', 'tag'], $content['modules']);
        $this->assertSame(['create', 'delete', 'update'], $content['actions']);
    }

    /**
     * Module réservé au super administrateur
     * @return void
     */
    public function testRights(): void
    {
        $log = $this->createActionLog();
        $headers = $this->adminSessionHeaders($this->marc);
        foreach (
            ['/admin/action_logs', '/admin/action_logs/' . $log->getId(), '/admin/action_log_filter_values']
            as $path
        ) {
            $this->assertProblem($this->requestV2('GET', $path, headers: $headers), 403);
        }
    }

    /**
     * Quatre actions sur trois jours, dont une sans auteur et une faite en se faisant passer pour marc
     * @return void
     */
    private function createLogs(): void
    {
        $date = fn(string $value) => new \DateTimeImmutable($value . '+00:00');
        $this->createActionLog(['label' => 'Vue', 'resourceId' => '4', 'createdAt' => $date('2026-03-01T08:00:00')]);
        $this->createActionLog([
            'user' => $this->louise,
            'action' => 'create',
            'resourceId' => '3',
            'createdAt' => $date('2026-03-02T08:00:00'),
        ]);
        $this->createActionLog([
            'user' => $this->louise,
            'resourceId' => '3',
            'changes' => ['color', 'translations.en.label'],
            'createdAt' => $date('2026-03-03T23:59:00'),
        ]);
        $this->createActionLog([
            'user' => $this->marc,
            'impersonator' => $this->louise,
            'module' => 'page',
            'action' => 'delete',
            'resource' => 'AdminPage',
            'resourceId' => '12',
            'label' => 'Accueil',
            'createdAt' => $date('2026-03-04T09:30:00'),
        ]);
    }

    /**
     * @param string $path
     * @return Response
     */
    private function get(string $path): Response
    {
        return $this->requestV2('GET', $path, headers: $this->headers);
    }
}
