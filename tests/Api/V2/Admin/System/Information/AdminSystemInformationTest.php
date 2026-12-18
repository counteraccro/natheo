<?php

declare(strict_types=1);
/**
 * Tests des informations système
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Api\V2\Admin\System\Information;

use App\Api\V2\Resource\Admin\System\Information\AdminSystemInformation;
use App\Enum\Admin\System\Information\DatabasePlatform;
use App\Enum\Admin\System\Information\NatheoCommand;
use App\Service\Api\Admin\Tools\Database\ApiAdminDatabaseService;
use App\Repository\Admin\System\WorkerHeartbeatRepository;
use App\Service\Global\WorkerStatus;
use App\Tests\Api\V2\AppApiV2TestCase;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class AdminSystemInformationTest extends AppApiV2TestCase
{
    /**
     * Informations lues sur l'installation et la connexion Doctrine, sans identifiants de la base
     * @return void
     */
    public function testGet(): void
    {
        $headers = $this->adminSessionHeaders($this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]));
        $response = $this->requestV2('GET', '/admin/system_information', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminSystemInformation::class);
        $content = $this->decode($response);

        $container = static::getContainer();
        $this->assertSame($container->getParameter('app.version'), $content['natheo']['version']);
        $this->assertSame($container->getParameter('kernel.environment'), $content['natheo']['environment']);
        $this->assertSame('http://localhost', $content['natheo']['siteUrl']);
        $this->assertSame(PHP_VERSION, $content['php']['version']);
        $this->assertContains('Core', $content['php']['extensions']);
        $this->assertSame((int) ini_get('upload_max_filesize') > 0, $content['php']['uploadMaxFilesize'] !== null);
        $uploadLimit = UploadedFile::getMaxFilesize();
        $this->assertSame($uploadLimit < PHP_INT_MAX ? $uploadLimit : null, $content['php']['uploadLimit']);

        $connection = $container->get(Connection::class);
        $this->assertSame(
            DatabasePlatform::fromPlatform($connection->getDatabasePlatform())->getSlug(),
            $content['database']['platform'],
        );
        $this->assertSame($connection->getServerVersion(), $content['database']['serverVersion']);
        $this->assertSame($connection->getDatabase(), $content['database']['name']);
        $this->assertSame(
            $container->get(ApiAdminDatabaseService::class)->getTotals(),
            array_intersect_key($content['database'], ['tableCount' => 0, 'rowCount' => 0, 'size' => 0]),
        );
        $this->assertGreaterThan(0, $content['database']['tableCount']);
        $this->assertSame(
            ['platform', 'serverVersion', 'host', 'port', 'name', 'tableCount', 'rowCount', 'size'],
            array_values(array_filter(array_keys($content['database']), fn(string $key) => $key[0] !== '@')),
        );
    }

    /**
     * Commandes de NatheoCommand dans l'ordre de l'enum, rôle traduit et moment où les lancer
     * @return void
     */
    public function testGetCommands(): void
    {
        $headers = $this->adminSessionHeaders($this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]));
        $commands = $this->decode($this->requestV2('GET', '/admin/system_information', headers: $headers))['commands'];

        $this->assertSame(array_column(NatheoCommand::cases(), 'value'), array_column($commands, 'name'));
        $purge = $commands[array_search(NatheoCommand::ACTION_LOG_PURGE->value, array_column($commands, 'name'))];
        $this->assertSame('schedule', $purge['usage']);
        $this->assertStringNotContainsString('info.command_role.', $purge['description']);
    }

    /**
     * État de messenger:consume d'après son dernier signe de vie
     * @return void
     */
    public function testGetWorker(): void
    {
        $headers = $this->adminSessionHeaders($this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]));
        $worker = fn() => $this->decode($this->requestV2('GET', '/admin/system_information', headers: $headers))[
            'worker'
        ];
        $record = fn(string $date) => $this->container
            ->get(WorkerHeartbeatRepository::class)
            ->record(WorkerStatus::TRANSPORT, new \DateTimeImmutable($date));

        $this->assertSame('never_started', $worker()['state']);
        $this->assertNull($worker()['lastSeenAt']);

        $record('-1 hour');
        $this->assertSame('stopped', $worker()['state']);

        $record('now');
        $this->assertSame('active', $worker()['state']);
        $this->assertNotNull($worker()['lastSeenAt']);
        $this->assertMatchesResourceItemJsonSchema(AdminSystemInformation::class);
    }

    /**
     * Chaque commande du namespace natheo est listée dans NatheoCommand
     * @return void
     */
    public function testEveryNatheoCommandListed(): void
    {
        $names = array_keys((new Application(self::$kernel))->all('natheo'));
        $this->assertNotEmpty($names);
        $this->assertSame([], array_diff($names, array_column(NatheoCommand::cases(), 'value')));
    }

    /**
     * Taille lue dans php.ini : unité convertie en octets, -1 donné comme illimité
     * @return void
     */
    public function testMemoryLimit(): void
    {
        $headers = $this->adminSessionHeaders($this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]));
        $initial = (string) ini_get('memory_limit');
        try {
            foreach (['1G' => 1024 ** 3, '-1' => null] as $value => $expected) {
                ini_set('memory_limit', (string) $value);
                $content = $this->decode($this->requestV2('GET', '/admin/system_information', headers: $headers));
                $this->assertSame($expected, $content['php']['memoryLimit'], (string) $value);
            }
        } finally {
            ini_set('memory_limit', $initial);
        }
    }

    /**
     * Module réservé au super administrateur ; refus sans jeton
     * @return void
     */
    public function testAccess(): void
    {
        $admin = $this->adminSessionHeaders($this->createUserAdmin(['disabled' => false, 'anonymous' => false]));
        $this->assertProblem($this->requestV2('GET', '/admin/system_information', headers: $admin), 403);
        $this->assertProblem($this->requestV2('GET', '/admin/system_information', self::HEADER_NONE), 401);
    }
}
