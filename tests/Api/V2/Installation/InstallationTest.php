<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Installation par l'API v2 : vérifications, test de la base, étapes et jeton
 */

namespace App\Tests\Api\V2\Installation;

use App\Api\V2\Resource\Installation\Installation;
use App\Entity\Admin\Content\Carousel\Carousel;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\System\User;
use App\Enum\Installation\DatabaseServer;
use App\Service\Admin\CommandService;
use App\Tests\Api\V2\AppApiV2TestCase;
use App\Tests\Helper\Installation\NotInstalledTrait;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpFoundation\Response;

class InstallationTest extends AppApiV2TestCase
{
    use NotInstalledTrait;

    /**
     * Base créée par l'étape configuration, supprimée après le test
     * @var string
     */
    private const string DATABASE = 'natheo_installation_test';

    /**
     * Rôle PostgreSQL sans droit sur les tables, supprimé après le test
     * @var string
     */
    private const string ROLE = 'natheo_installation_role';

    private const array SITE = ['name' => 'Mon site', 'locale' => 'en', 'address' => 'https://exemple.test'];

    private const array ACCOUNT = [
        'login' => 'Camille',
        'email' => 'camille@exemple.test',
        'password' => 'Motdepasse-2026!',
    ];

    public function setUp(): void
    {
        $this->startNotInstalled();
        parent::setUp();
    }

    protected function tearDown(): void
    {
        $params = $this->getServerParams();
        parent::tearDown();
        $connection = DriverManager::getConnection($params);
        $connection->executeStatement('DROP DATABASE IF EXISTS ' . self::DATABASE);
        $connection->close();
        $this->stopNotInstalled();
    }

    /**
     * Vérifications et état d'une installation à faire, dans la langue demandée
     * @return void
     */
    public function testGet(): void
    {
        $response = $this->requestV2('GET', '/installation?locale=en', self::HEADER_NONE);
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getContent());
        $this->assertMatchesResourceItemJsonSchema(Installation::class, 'installation_get');

        $content = $this->decode($response);
        $this->assertSame('new', $content['state']);
        $this->assertSame('http://localhost', $content['siteAddress']);
        $this->assertContains($this->getServer()->getSlug(), $content['databaseServers']);
        $this->assertSame(
            ['php', 'extensions', 'database_servers', 'folders', 'media', 'configuration'],
            array_column($content['checks'], 'name'),
        );
        $this->assertSame(
            $this->translator->trans(
                'installation.check.php_title',
                ['version' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION],
                'installation',
                'en',
            ),
            $content['checks'][0]['title'],
        );
    }

    /**
     * Installation refusée sur la base d'un site existant sans NATHEO_INSTALLED
     * @return void
     */
    public function testUndeclaredSite(): void
    {
        $this->createUser(['founder' => true]);
        $this->assertSame(
            'undeclared',
            $this->decode($this->requestV2('GET', '/installation', self::HEADER_NONE))['state'],
        );
        $this->assertProblem($this->step('configuration', $this->getDatabase()), 403);
        $this->assertProblem($this->checkDatabase($this->getDatabase()), 403);
    }

    /**
     * États de la base : pleine, absente, accès refusés, serveur injoignable
     * @return void
     */
    public function testDatabaseCheck(): void
    {
        $content = $this->decode($this->checkDatabase($this->getDatabase(['name' => $this->getCurrentDatabase()])));
        $this->assertMatchesResourceItemJsonSchema(Installation::class, 'installation_database_check_post');
        $this->assertSame('not_empty', $content['status']);
        $this->assertFalse($content['usable']);
        $this->assertStringContainsString($this->getCurrentDatabase(), $content['message']);

        $content = $this->decode($this->checkDatabase($this->getDatabase()));
        $this->assertSame('to_create', $content['status']);
        $this->assertTrue($content['usable']);
        $this->assertMatchesRegularExpression('/^(MySQL|MariaDB|PostgreSQL) \d+/', $content['server']);

        $content = $this->decode($this->checkDatabase($this->getDatabase(['port' => 1])));
        $this->assertSame('unreachable', $content['status']);
        $this->assertNull($content['server']);

        $content = $this->decode(
            $this->checkDatabase($this->getDatabase(['user' => 'inconnu', 'password' => 'mauvais'])),
        );
        $this->assertSame('credentials_refused', $content['status']);
        $this->assertFileDoesNotExist($this->getInstallationDirectory() . '/.env.local');
    }

    /**
     * Violations des formulaires, par champ
     * @return void
     */
    public function testValidation(): void
    {
        $content = $this->assertProblem(
            $this->checkDatabase(['server' => 'oracle', 'host' => '', 'port' => 0, 'user' => '', 'name' => 'a b']),
            422,
        );
        $this->assertEqualsCanonicalizing(
            ['server', 'host', 'port', 'user', 'name'],
            array_values(array_unique(array_column($content['violations'], 'propertyPath'))),
        );

        $content = $this->assertProblem(
            $this->post('/installation/site_check', ['name' => ' ', 'locale' => 'de', 'address' => 'exemple']),
            422,
        );
        $this->assertEqualsCanonicalizing(
            ['name', 'locale', 'address'],
            array_values(array_unique(array_column($content['violations'], 'propertyPath'))),
        );
        $this->assertSame(204, $this->post('/installation/site_check', self::SITE)->getStatusCode());

        $content = $this->assertProblem(
            $this->post('/installation/account_check', ['login' => '', 'email' => 'camille', 'password' => 'court']),
            422,
        );
        $this->assertEqualsCanonicalizing(
            ['login', 'email', 'password'],
            array_values(array_unique(array_column($content['violations'], 'propertyPath'))),
        );
        $this->assertSame(204, $this->post('/installation/account_check', self::ACCOUNT)->getStatusCode());
        $this->assertSame(0, $this->countFounders());
    }

    /**
     * Parcours complet sur la base de test, qui a déjà ses tables
     * @return void
     */
    public function testInstallation(): void
    {
        $commandService = $this->createMock(CommandService::class);
        $commandService->expects($this->once())->method('createSchema');
        $this->client->disableReboot();
        $this->container->set(CommandService::class, $commandService);

        $response = $this->step('configuration', $this->getDatabase());
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getContent());
        $this->assertMatchesResourceItemJsonSchema(Installation::class, 'installation_configuration_post');
        $content = $this->decode($response);
        $this->assertSame('configuration', $content['step']);
        $token = $content['token'];

        $env = $this->readEnv();
        $this->assertSame('prod', $env['APP_ENV']);
        $this->assertSame('0', $env['NATHEO_INSTALLED']);
        $this->assertSame(self::DATABASE, $env['NATHEO_DBNAME']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $env['APP_SECRET']);
        $connection = DriverManager::getConnection([...$this->getServerParams(), 'dbname' => self::DATABASE]);
        $this->assertSame(self::DATABASE, $connection->getDatabase());
        $this->assertSame('1', (string) $connection->fetchOne('SELECT 1'));
        $connection->close();

        // Autre navigateur, sans le jeton
        $this->assertSame(
            'started',
            $this->decode($this->requestV2('GET', '/installation', self::HEADER_NONE))['state'],
        );
        $this->assertProblem($this->step('configuration', $this->getDatabase()), 403);
        $this->assertProblem($this->step('schema'), 403);
        $this->assertProblem($this->step('schema', token: 'faux'), 403);

        // Même navigateur
        $state = $this->requestV2(
            'GET',
            '/installation',
            self::HEADER_NONE,
            headers: ['HTTP_X_INSTALLATION_TOKEN' => $token],
        );
        $this->assertSame('resumable', $this->decode($state)['state']);
        $data = ['site' => self::SITE, 'account' => self::ACCOUNT];
        $this->assertProblem($this->step('data', $data, $token), 409);
        $this->assertProblem($this->step('finish', token: $token), 409);

        $this->assertSame(200, $this->step('schema', token: $token)->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(Installation::class, 'installation_schema_post');

        $invalid = ['site' => self::SITE, 'account' => [...self::ACCOUNT, 'email' => 'camille']];
        $violations = $this->assertProblem($this->step('data', $invalid, $token), 422)['violations'];
        $this->assertSame('account.email', $violations[0]['propertyPath']);

        // Rejouée, l'étape garde un seul compte fondateur
        $this->assertSame(200, $this->step('data', $data, $token)->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(Installation::class, 'installation_data_post');
        $data['account']['login'] = 'Camille B.';
        $this->assertSame(200, $this->step('data', $data, $token)->getStatusCode());
        $this->assertSame(1, $this->countFounders());
        $founder = $this->em->getRepository(User::class)->findOneBy(['founder' => true]);
        $this->assertSame('Camille B.', $founder->getLogin());
        $this->assertSame(self::ACCOUNT['email'], $founder->getEmail());

        $response = $this->step('finish', token: $token);
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getContent());
        $this->assertMatchesResourceItemJsonSchema(Installation::class, 'installation_finish_post');
        $this->assertSame('1', $this->readEnv()['NATHEO_INSTALLED']);
        $this->assertFileDoesNotExist($this->getInstallationDirectory() . '/installation.lock');

        $workerToken = $this->decode($response)['token'];
        $worker = $this->requestV2(
            'GET',
            '/installation/worker',
            self::HEADER_NONE,
            headers: ['HTTP_X_INSTALLATION_TOKEN' => $workerToken],
        );
        $this->assertSame('never_started', $this->decode($worker)['state']);
        $this->assertMatchesResourceItemJsonSchema(Installation::class, 'installation_worker_get');
        $this->assertProblem($this->requestV2('GET', '/installation/worker', self::HEADER_NONE), 404);
    }

    /**
     * Contenu de démonstration ajouté une seule fois, sans autre compte que le fondateur
     * @return void
     */
    public function testDemo(): void
    {
        $this->client->disableReboot();
        $this->container->set(CommandService::class, $this->createStub(CommandService::class));
        $token = $this->decode($this->step('configuration', $this->getDatabase()))['token'];
        $this->step('schema', token: $token);
        $this->step('data', ['site' => self::SITE, 'account' => self::ACCOUNT], $token);
        $users = $this->em->getRepository(User::class)->count();

        $response = $this->step('demo', token: $token);
        $this->assertSame(200, $response->getStatusCode(), (string) $response->getContent());
        $this->assertMatchesResourceItemJsonSchema(Installation::class, 'installation_demo_post');
        $pages = $this->em->getRepository(Page::class)->count();
        $this->assertGreaterThan(0, $pages);
        $founder = $this->em->getRepository(User::class)->findOneBy(['founder' => true]);
        $carousels = $this->em->getRepository(Carousel::class)->findAll();
        $this->assertCount(3, $carousels);
        foreach ($carousels as $carousel) {
            $this->assertSame($founder?->getId(), $carousel->getUser()?->getId());
            $this->assertGreaterThan(0, $carousel->getCarouselImages()->count());
        }

        $this->assertSame(200, $this->step('demo', token: $token)->getStatusCode());
        $this->assertSame($pages, $this->em->getRepository(Page::class)->count());
        $this->assertSame(3, $this->em->getRepository(Carousel::class)->count());
        $this->assertSame($users, $this->em->getRepository(User::class)->count());
    }

    /**
     * Base recréée vide en cours d'installation : toutes les étapes sont à refaire
     * @return void
     */
    public function testEmptiedDatabase(): void
    {
        $this->client->disableReboot();
        $this->container->set(CommandService::class, $this->createStub(CommandService::class));
        $token = $this->decode($this->step('configuration', $this->getDatabase()))['token'];
        $this->assertSame(200, $this->step('schema', token: $token)->getStatusCode());

        $this->assertSame(200, $this->step('configuration', $this->getDatabase(), $token)->getStatusCode());
        $data = ['site' => self::SITE, 'account' => self::ACCOUNT];
        $this->assertProblem($this->step('data', $data, $token), 409);
    }

    /**
     * PostgreSQL : tables d'un autre rôle comptées, même sans droit de les lire
     * @return void
     */
    public function testDatabaseOfAnotherRole(): void
    {
        if ($this->getServer() !== DatabaseServer::POSTGRESQL) {
            $this->markTestSkipped('Propre à PostgreSQL');
        }
        $server = DriverManager::getConnection($this->getServerParams());
        if (!$server->fetchOne('SELECT rolsuper FROM pg_roles WHERE rolname = CURRENT_USER')) {
            $server->close();
            $this->markTestSkipped('Création d\'un rôle refusée au compte de test');
        }
        $server->executeStatement('CREATE DATABASE ' . self::DATABASE);
        $server->executeStatement('DROP ROLE IF EXISTS ' . self::ROLE);
        $server->executeStatement('CREATE ROLE ' . self::ROLE . " LOGIN PASSWORD 'secret'");
        try {
            $owner = DriverManager::getConnection([...$this->getServerParams(), 'dbname' => self::DATABASE]);
            $owner->executeStatement('CREATE TABLE article (id INT)');
            $owner->close();

            $database = $this->getDatabase(['user' => self::ROLE, 'password' => 'secret']);
            $this->assertSame('not_empty', $this->decode($this->checkDatabase($database))['status']);
        } finally {
            $server->executeStatement('DROP ROLE ' . self::ROLE);
            $server->close();
        }
    }

    /**
     * Première étape en échec : le verrou est retiré, un nouvel essai reste possible
     * @return void
     */
    public function testConfigurationFailure(): void
    {
        $directory = $this->getInstallationDirectory();
        mkdir($directory . '/.env.local');
        $this->assertProblem($this->step('configuration', $this->getDatabase()), 500);
        rmdir($directory . '/.env.local');
        $this->assertFileDoesNotExist($directory . '/installation.lock');
        $this->assertSame(200, $this->step('configuration', $this->getDatabase())->getStatusCode());
    }

    /**
     * Nombre d'essais de connexion limité par IP
     * @return void
     */
    public function testDatabaseCheckLimit(): void
    {
        $headers = ['REMOTE_ADDR' => self::getFaker()->unique()->ipv4()];
        $database = $this->getDatabase(['port' => 1]);
        for ($attempt = 0; $attempt < 40; $attempt++) {
            $this->assertSame(200, $this->checkDatabase($database, $headers)->getStatusCode());
        }
        $response = $this->checkDatabase($database, $headers);
        $this->assertProblem($response, 429);
        $this->assertTrue($response->headers->has('Retry-After'));
    }

    /**
     * @param string $path
     * @param array $body
     * @param array<string, string> $headers
     * @return Response
     */
    private function post(string $path, array $body, array $headers = []): Response
    {
        $headers += ['REMOTE_ADDR' => self::getFaker()->unique()->ipv4()];
        return $this->requestV2('POST', $path, self::HEADER_NONE, $body, headers: $headers);
    }

    /**
     * @param array $database
     * @param array<string, string> $headers
     * @return Response
     */
    private function checkDatabase(array $database, array $headers = []): Response
    {
        return $this->post('/installation/database_check', $database, $headers);
    }

    /**
     * @param string $step
     * @param array $body
     * @param string|null $token
     * @return Response
     */
    private function step(string $step, array $body = [], ?string $token = null): Response
    {
        $headers = $token === null ? [] : ['HTTP_X_INSTALLATION_TOKEN' => $token];
        return $this->post('/installation/steps/' . $step, $body, $headers);
    }

    /**
     * Accès de la connexion de test, sur une base qui n'existe pas
     * @param array $overrides
     * @return array
     */
    private function getDatabase(array $overrides = []): array
    {
        $params = $this->getServerParams();
        return [
            'server' => $this->getServer()->getSlug(),
            'host' => $params['host'],
            'port' => $params['port'],
            'user' => $params['user'],
            'password' => (string) ($params['password'] ?? ''),
            'name' => self::DATABASE,
            ...$overrides,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getServerParams(): array
    {
        $params = $this->getConnection()->getParams();
        return array_intersect_key($params, array_flip(['driver', 'host', 'port', 'user', 'password', 'charset'])) + [
            'port' => 3306,
            'dbname' => $this->getServer() === DatabaseServer::POSTGRESQL ? 'postgres' : null,
        ];
    }

    private function getServer(): DatabaseServer
    {
        return $this->getConnection()->getDatabasePlatform() instanceof PostgreSQLPlatform
            ? DatabaseServer::POSTGRESQL
            : DatabaseServer::MYSQL;
    }

    private function getCurrentDatabase(): string
    {
        return (string) $this->getConnection()->getDatabase();
    }

    private function getConnection(): Connection
    {
        return static::getContainer()->get(Connection::class);
    }

    private function countFounders(): int
    {
        return $this->em->getRepository(User::class)->count(['founder' => true]);
    }

    /**
     * @return array<string, string>
     */
    private function readEnv(): array
    {
        return (new Dotenv())->parse((string) file_get_contents($this->getInstallationDirectory() . '/.env.local'));
    }
}
