<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de /admin/log_files : liste, lecture, lignes, téléchargement et suppression
 */

namespace App\Tests\Api\V2\Admin\System\Log;

use App\Api\V2\Resource\Admin\System\Log\AdminLogEntry;
use App\Api\V2\Resource\Admin\System\Log\AdminLogFile;
use App\Entity\Admin\System\ActionLog;
use App\Service\Api\Admin\System\Log\ApiAdminLogService;
use App\Tests\Api\V2\AppApiV2TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class AdminLogFileTest extends AppApiV2TestCase
{
    /**
     * Environnement des fichiers écrits par le test, absent des vrais logs
     * @var string
     */
    private const string ENV = 'phpunitlog';

    private const string APP_FILE = self::ENV . '-2026-01-02.log';

    private const string AUTH_FILE = 'cms/' . self::ENV . '/auth-2026-01-03.log';

    private array $headers;

    private string $logDir;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->headers = $this->adminSessionHeaders(
            $this->createUserSuperAdmin(['login' => 'louise', 'disabled' => false]),
        );
        $this->logDir = (string) static::getContainer()->getParameter('kernel.logs_dir');

        $lines = [];
        foreach (range(1, 30) as $i) {
            $level = match (true) {
                $i % 10 === 0 => 'ERROR',
                $i % 5 === 0 => 'WARNING',
                $i % 2 === 0 => 'DEBUG',
                default => 'INFO',
            };
            $lines[] = $this->line(
                sprintf('Message n°%d', $i),
                $level,
                $i,
                $i === 30 ? ['sql' => 'SELECT "état"'] : [],
            );
        }
        $lines[] = 'ligne libre';
        $this->write(self::APP_FILE, implode("\n", $lines) . "\n\n");
        $this->write(self::AUTH_FILE, $this->line('Connexion de louise', 'INFO', 1) . "\n");
        $this->write('cms/' . self::ENV . '/notes.txt', 'pas un log');
    }

    /**
     * @return void
     */
    protected function tearDown(): void
    {
        (new Filesystem())->remove([$this->logDir . '/' . self::APP_FILE, $this->logDir . '/cms/' . self::ENV]);
        parent::tearDown();
    }

    /**
     * Liste : fichiers .log seulement, date, environnement et canal lus dans le nom, filtres
     * @return void
     */
    public function testGetCollection(): void
    {
        $response = $this->get('/admin/log_files?environment=' . self::ENV);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminLogFile::class);
        $members = $this->decode($response)['member'];
        $this->assertSame([self::AUTH_FILE, self::APP_FILE], array_column($members, 'path'));
        $this->assertSame(
            ['auth', self::ENV, '2026-01-03'],
            [$members[0]['channel'], $members[0]['environment'], $members[0]['date']],
        );
        $this->assertSame('app', $members[1]['channel']);
        $this->assertSame(ApiAdminLogService::encodeId(self::APP_FILE), $members[1]['id']);

        $paths = fn(string $query) => array_column(
            $this->decode($this->get('/admin/log_files?' . $query))['member'],
            'path',
        );
        $this->assertSame([self::APP_FILE], $paths('environment=' . self::ENV . '&channel=app'));
        $this->assertSame([self::AUTH_FILE], $paths('environment=' . self::ENV . '&date=2026-01-03'));
        $this->assertSame([], $paths('environment=' . self::ENV . '&date=2026-01-04'));

        $this->assertProblem($this->get('/admin/log_files?channel=unknown'), 422);
        $this->assertProblem($this->get('/admin/log_files?date=hier'), 422);
    }

    /**
     * Un fichier et ses lignes par groupe de niveaux ; 404 pour un chemin absent, hors du dossier des logs ou qui
     * n'est pas un .log
     * @return void
     */
    public function testGet(): void
    {
        $response = $this->get('/admin/log_files/' . ApiAdminLogService::encodeId(self::APP_FILE));
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminLogFile::class);
        $content = $this->decode($response);
        $this->assertSame(31, $content['lineCount']);
        $this->assertSame(
            ['error' => 3, 'warning' => 3, 'info' => 12, 'debug' => 12],
            array_diff_key($content['levelCounts'], ['@type' => true]),
        );

        foreach (
            ['absent-2026-01-01.log', '../../composer.json', '../log/../../.env', 'cms/' . self::ENV . '/notes.txt']
            as $path
        ) {
            $this->assertProblem($this->get('/admin/log_files/' . ApiAdminLogService::encodeId($path)), 404);
        }
        $this->assertEquals(404, $this->get('/admin/log_files/' . base64_encode('../../.env'))->getStatusCode());
        $this->assertProblem($this->get('/admin/log_files/' . ApiAdminLogService::encodeId("a\0.log")), 404);
    }

    /**
     * Lignes : plus récentes d'abord, pagination, filtre de niveau, recherche dans le contexte, ligne libre
     * @return void
     */
    public function testGetEntries(): void
    {
        $path = '/admin/log_files/' . ApiAdminLogService::encodeId(self::APP_FILE) . '/entries';
        $response = $this->get($path . '?itemsPerPage=5');
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminLogEntry::class);
        $content = $this->decode($response);
        $this->assertSame(31, $content['totalItems']);
        $this->assertSame([31, 30, 29, 28, 27], array_column($content['member'], 'line'));
        $this->assertSame('/api/v2' . $path . '/31', $content['member'][0]['@id']);
        $this->assertSame(
            ['ligne libre', null, null],
            [$content['member'][0]['message'], $content['member'][0]['level'], $content['member'][0]['datetime']],
        );
        $this->assertSame(
            ['error', 'Message n°30'],
            [$content['member'][1]['level'], $content['member'][1]['message']],
        );
        $this->assertStringContainsString('"sql": "SELECT \"état\""', (string) $content['member'][1]['context']);
        $this->assertNull($content['member'][2]['context']);

        $page = $this->decode($this->get($path . '?itemsPerPage=5&page=7'));
        $this->assertSame([1], array_column($page['member'], 'line'));
        $this->assertSame([], $this->decode($this->get($path . '?itemsPerPage=5&page=8'))['member']);

        $errors = $this->decode($this->get($path . '?level=error'));
        $this->assertSame([30, 20, 10], array_column($errors['member'], 'line'));
        $this->assertSame(
            [30],
            array_column($this->decode($this->get($path . '?search=' . rawurlencode('ÉTAT')))['member'], 'line'),
        );
        $this->assertSame(
            [12],
            array_column($this->decode($this->get($path . '?search=' . rawurlencode('n°12')))['member'], 'line'),
        );

        $this->assertProblem($this->get($path . '?level=notice'), 422);
        $this->assertProblem(
            $this->get('/admin/log_files/' . ApiAdminLogService::encodeId('../../composer.json') . '/entries'),
            404,
        );
    }

    /**
     * Téléchargement : fichier brut en pièce jointe
     * @return void
     */
    public function testGetContent(): void
    {
        $response = $this->get('/admin/log_files/' . ApiAdminLogService::encodeId(self::AUTH_FILE) . '/content');
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertInstanceOf(BinaryFileResponse::class, $response);
        $this->assertStringContainsString(
            'attachment; filename=auth-2026-01-03.log',
            (string) $response->headers->get('Content-Disposition'),
        );
        $this->assertStringStartsWith('text/plain', (string) $response->headers->get('Content-Type'));

        $this->assertProblem(
            $this->get('/admin/log_files/' . ApiAdminLogService::encodeId('../../.env') . '/content'),
            404,
        );
    }

    /**
     * Suppression : fichier retiré et journalisé avec son chemin ; 404 ensuite
     * @return void
     */
    public function testDelete(): void
    {
        $id = ApiAdminLogService::encodeId(self::AUTH_FILE);
        $response = $this->requestV2('DELETE', '/admin/log_files/' . $id, headers: $this->headers);
        $this->assertEquals(204, $response->getStatusCode());
        $this->assertFileDoesNotExist($this->logDir . '/' . self::AUTH_FILE);
        $this->assertProblem($this->requestV2('DELETE', '/admin/log_files/' . $id, headers: $this->headers), 404);

        $log = $this->em->getRepository(ActionLog::class)->findOneBy(['module' => 'log', 'action' => 'delete']);
        $this->assertSame([$id, self::AUTH_FILE], [$log?->getResourceId(), $log?->getLabel()]);
    }

    /**
     * Module réservé au super administrateur
     * @return void
     */
    public function testRights(): void
    {
        $headers = $this->adminSessionHeaders($this->createUserAdmin(['disabled' => false]));
        $id = ApiAdminLogService::encodeId(self::AUTH_FILE);
        $this->assertProblem($this->requestV2('GET', '/admin/log_files', headers: $headers), 403);
        $this->assertProblem($this->requestV2('GET', '/admin/log_files/' . $id . '/entries', headers: $headers), 403);
        $this->assertProblem($this->requestV2('GET', '/admin/log_files/' . $id . '/content', headers: $headers), 403);
        $this->assertProblem($this->requestV2('DELETE', '/admin/log_files/' . $id, headers: $headers), 403);
        $this->assertFileExists($this->logDir . '/' . self::AUTH_FILE);
    }

    /**
     * Ligne JSON au format de Monolog
     * @param string $message
     * @param string $level
     * @param int $second
     * @param array $context
     * @return string
     */
    private function line(string $message, string $level, int $second, array $context = []): string
    {
        return json_encode(
            [
                'message' => $message,
                'context' => $context,
                'level' => 200,
                'level_name' => $level,
                'channel' => 'app',
                'datetime' => sprintf('2026-01-02T10:00:%02d.000000+00:00', $second % 60),
                'extra' => [],
            ],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );
    }

    /**
     * @param string $path relatif au dossier des logs
     * @param string $content
     * @return void
     */
    private function write(string $path, string $content): void
    {
        (new Filesystem())->dumpFile($this->logDir . '/' . $path, $content);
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
