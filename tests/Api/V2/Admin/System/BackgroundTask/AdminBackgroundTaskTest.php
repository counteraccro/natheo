<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de /admin/background_tasks
 */

namespace App\Tests\Api\V2\Admin\System\BackgroundTask;

use App\Api\V2\Resource\Admin\System\BackgroundTask\AdminBackgroundTask;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskError;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskSource;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskStatus;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskType;
use App\Tests\Api\V2\AppApiV2TestCase;
use Symfony\Component\HttpFoundation\Response;

class AdminBackgroundTaskTest extends AppApiV2TestCase
{
    private array $headers;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->headers = $this->adminSessionHeaders($this->createUserSuperAdmin(['disabled' => false]));
    }

    /**
     * De la plus récente à la plus ancienne, avec la durée et le nom d'une tâche sans libellé
     * @return void
     */
    public function testGetCollection(): void
    {
        $this->createTasks();
        $response = $this->get('/admin/background_tasks');
        $this->assertSame(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminBackgroundTask::class);
        $members = $this->decode($response)['member'];
        $this->assertSame(['Purge du journal des actions', 'site.sql', 'Bienvenue'], array_column($members, 'label'));
        $this->assertSame(['waiting', 'failed', 'success'], array_column($members, 'status'));
        $this->assertSame([null, 'visit', 'command'], array_column($members, 'source'));
        $this->assertSame([null, 75, null], array_column($members, 'duration'));
        $this->assertSame('disque plein', $members[1]['error']);
        $this->assertSame('2026-03-02T10:00:00+00:00', $members[1]['startedAt']);
    }

    /**
     * Filtres : recherche, type, état ; valeur inconnue refusée
     * @return void
     */
    public function testFilters(): void
    {
        $this->createTasks();
        $labels = fn(string $query) => array_column(
            $this->decode($this->get('/admin/background_tasks?' . $query))['member'],
            'label',
        );
        $this->assertSame(['Bienvenue'], $labels('search=BIENV'));
        $this->assertSame(['site.sql'], $labels('type=database_backup'));
        $this->assertSame(['site.sql'], $labels('state=failed'));
        $this->assertSame([], $labels('type=email&state=failed'));
        $this->assertProblem($this->get('/admin/background_tasks?state=perdu'), 422);
        $this->assertProblem($this->get('/admin/background_tasks?type=perdu'), 422);
    }

    /**
     * Requête de sql=true exécutable telle quelle
     * @return void
     */
    public function testSql(): void
    {
        $this->createTasks();
        $content = $this->decode($this->get('/admin/background_tasks?type=email&sql=true'));
        $this->assertCount(1, $this->em->getConnection()->fetchAllAssociative($content['sql']));
    }

    /**
     * Une tâche ; 404 pour une tâche absente
     * @return void
     */
    public function testGet(): void
    {
        $task = $this->createBackgroundTask(['label' => 'Mot de passe']);
        $response = $this->get('/admin/background_tasks/' . $task->getId());
        $this->assertSame(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminBackgroundTask::class);
        $this->assertSame('Mot de passe', $this->decode($response)['label']);
        $this->assertProblem($this->get('/admin/background_tasks/999999'), 404);
    }

    /**
     * Une erreur connue est traduite dans la langue demandée, un autre message est rendu tel quel
     * @return void
     */
    public function testError(): void
    {
        $known = $this->createBackgroundTask(['error' => BackgroundTaskError::INTERRUPTED->value])->getId();
        $other = $this->createBackgroundTask(['error' => 'Connection timed out'])->getId();
        $error = fn(?int $id, string $locale) => $this->decode(
            $this->get('/admin/background_tasks/' . $id . '?locale=' . $locale),
        )['error'];

        $this->assertStringStartsWith('Le serveur a interrompu', $error($known, 'fr'));
        $this->assertStringStartsWith('The server interrupted', $error($known, 'en'));
        $this->assertSame('Connection timed out', $error($other, 'en'));
    }

    /**
     * Module réservé au super administrateur
     * @return void
     */
    public function testRights(): void
    {
        $task = $this->createBackgroundTask();
        $headers = $this->adminSessionHeaders($this->createUserAdmin(['disabled' => false]));
        foreach (['/admin/background_tasks', '/admin/background_tasks/' . $task->getId()] as $path) {
            $this->assertProblem($this->requestV2('GET', $path, headers: $headers), 403);
        }
    }

    /**
     * @return void
     */
    private function createTasks(): void
    {
        $this->createBackgroundTask(['createdAt' => new \DateTimeImmutable('2026-03-01T10:00:00+00:00')]);
        $this->createBackgroundTask([
            'type' => BackgroundTaskType::DATABASE_BACKUP,
            'label' => 'site.sql',
            'status' => BackgroundTaskStatus::FAILED,
            'source' => BackgroundTaskSource::VISIT,
            'error' => 'disque plein',
            'createdAt' => new \DateTimeImmutable('2026-03-02T09:59:00+00:00'),
            'startedAt' => new \DateTimeImmutable('2026-03-02T10:00:00+00:00'),
            'finishedAt' => new \DateTimeImmutable('2026-03-02T10:01:15+00:00'),
        ]);
        $this->createBackgroundTask([
            'type' => BackgroundTaskType::ACTION_LOG_PURGE,
            'label' => null,
            'status' => BackgroundTaskStatus::WAITING,
            'source' => null,
            'attempts' => 0,
            'createdAt' => new \DateTimeImmutable('2026-03-03T10:00:00+00:00'),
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
