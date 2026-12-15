<?php

declare(strict_types=1);
/**
 * Tests des sauvegardes de la base
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Api\V2\Admin\Tools\Database;

use App\Api\V2\Resource\Admin\Tools\Database\AdminDatabaseBackup;
use App\Entity\Admin\System\ActionLog;
use App\Message\Tools\DumpSql;
use App\Tests\Api\V2\AppApiV2TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Messenger\Transport\TransportInterface;

class AdminDatabaseBackupTest extends AppApiV2TestCase
{
    public function tearDown(): void
    {
        // Dossier propre à l'environnement de test
        (new Filesystem())->remove($this->getDirectory());
        parent::tearDown();
    }

    /**
     * Liste la plus récente d'abord, téléchargement, suppression journalisée ; noms invalides en 404
     * @return void
     */
    public function testListDownloadDelete(): void
    {
        $headers = $this->superAdminHeaders();
        $this->writeBackup('ancienne.sql', 'SELECT 1;', strtotime('-1 day'));
        $this->writeBackup('recente.sql', 'SELECT 2;', time());
        $this->writeBackup('ignore.txt', 'x', time());

        $response = $this->requestV2('GET', '/admin/database_backups', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminDatabaseBackup::class);
        $member = $this->decode($response)['member'];
        $this->assertSame(['recente.sql', 'ancienne.sql'], array_column($member, 'id'));
        $this->assertSame(9, $member[0]['size']);

        $response = $this->requestV2('GET', '/admin/database_backups/ancienne.sql/content', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertStringContainsString('ancienne.sql', (string) $response->headers->get('Content-Disposition'));

        $response = $this->requestV2('DELETE', '/admin/database_backups/ancienne.sql', headers: $headers);
        $this->assertEquals(204, $response->getStatusCode());
        $this->assertFileDoesNotExist($this->getDirectory() . 'ancienne.sql');
        $log = $this->em->getRepository(ActionLog::class)->findOneBy(['module' => 'database_manager']);
        $this->assertSame(
            ['delete', 'ancienne.sql', 'ancienne.sql'],
            [$log?->getAction(), $log?->getResourceId(), $log?->getLabel()],
        );

        foreach (['ancienne.sql', 'absente.sql'] as $name) {
            $this->assertProblem(
                $this->requestV2('DELETE', '/admin/database_backups/' . $name, headers: $headers),
                404,
            );
            $this->assertProblem(
                $this->requestV2('GET', '/admin/database_backups/' . $name . '/content', headers: $headers),
                404,
            );
        }
        $this->assertEquals(
            404,
            $this->requestV2(
                'GET',
                '/admin/database_backups/..%2Frecente.sql/content',
                headers: $headers,
            )->getStatusCode(),
        );
    }

    /**
     * Demande mise en file avec le nom choisi ou daté, journalisée ; 202 sans corps
     * @return void
     */
    public function testCreate(): void
    {
        $headers = $this->superAdminHeaders();

        $response = $this->requestV2(
            'POST',
            '/admin/database_backups',
            body: ['tables' => ['user', 'sql_manager', 'user'], 'content' => 'structure', 'name' => 'avant-migration'],
            headers: $headers,
        );
        $this->assertEquals(202, $response->getStatusCode());
        $this->assertSame('', (string) $response->getContent());
        $this->requestV2('POST', '/admin/database_backups', body: ['content' => 'all'], headers: $headers);

        $options = array_map(fn(DumpSql $message) => $message->getOptions(), $this->messages());
        $this->assertSame(
            ['filename' => 'avant-migration', 'all' => false, 'tables' => ['user', 'sql_manager'], 'data' => 'table'],
            $options[0],
        );
        $this->assertTrue($options[1]['all']);
        $this->assertSame('data_table', $options[1]['data']);
        $this->assertMatchesRegularExpression(
            '/^file_dump_\d{4}-\d{2}-\d{2}-\d{2}-\d{2}-\d{2}$/',
            $options[1]['filename'],
        );
        $log = $this->em->getRepository(ActionLog::class)->findOneBy(['module' => 'database_manager']);
        $this->assertSame(['create', 'avant-migration.sql'], [$log?->getAction(), $log?->getLabel()]);
    }

    /**
     * Nom invalide ou pris, table inconnue, contenu inconnu : 422 ; module réservé au super administrateur
     * @return void
     */
    public function testErrors(): void
    {
        $headers = $this->superAdminHeaders();
        $this->writeBackup('existe.sql', '', time());

        foreach (
            [
                [['name' => '../evasion', 'content' => 'all'], 'name'],
                [['name' => 'existe', 'content' => 'all'], 'name'],
                [['tables' => ['user', 'absente'], 'content' => 'all'], 'tables[1]'],
                [['content' => 'data_table'], 'content'],
            ]
            as [$body, $path]
        ) {
            $content = $this->assertProblem(
                $this->requestV2('POST', '/admin/database_backups', body: $body, headers: $headers),
                422,
            );
            $this->assertSame($path, $content['violations'][0]['propertyPath'], json_encode($body));
        }
        $this->assertSame([], $this->messages());

        $admin = $this->adminSessionHeaders($this->createUserAdmin(['disabled' => false, 'anonymous' => false]));
        $this->assertProblem($this->requestV2('GET', '/admin/database_backups', headers: $admin), 403);
    }

    /**
     * @return array<string, string>
     */
    private function superAdminHeaders(): array
    {
        return $this->adminSessionHeaders($this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]));
    }

    /**
     * Messages de sauvegarde en attente dans la file
     * @return DumpSql[]
     */
    private function messages(): array
    {
        /** @var TransportInterface $transport */
        $transport = static::getContainer()->get('messenger.transport.async');
        $messages = [];
        // Le transport Doctrine rend un message par appel
        while (($envelopes = [...$transport->get()]) !== []) {
            foreach ($envelopes as $envelope) {
                $transport->ack($envelope);
                if ($envelope->getMessage() instanceof DumpSql) {
                    $messages[] = $envelope->getMessage();
                }
            }
        }
        return $messages;
    }

    /**
     * @param string $name
     * @param string $content
     * @param int $time
     * @return void
     */
    private function writeBackup(string $name, string $content, int $time): void
    {
        $filesystem = new Filesystem();
        $filesystem->dumpFile($this->getDirectory() . $name, $content);
        touch($this->getDirectory() . $name, $time);
    }

    /**
     * @return string
     */
    private function getDirectory(): string
    {
        return static::getContainer()->getParameter('app.dump_directory');
    }
}
