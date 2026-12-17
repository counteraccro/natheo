<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 3.0
 * Test de l'écriture des logs de connexion et de modification des données
 */

namespace App\Tests\Service;

use App\Enum\Admin\System\Log\LogLevel;
use App\Service\Api\Admin\System\Log\ApiAdminLogService;
use App\Service\LoggerService;
use App\Tests\AppWebTestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Contracts\Translation\LocaleAwareInterface;

class LoggerServiceTest extends AppWebTestCase
{
    private LoggerService $loggerService;

    private ApiAdminLogService $logService;

    public function setUp(): void
    {
        parent::setUp();
        $this->loggerService = $this->container->get(LoggerService::class);
        $this->logService = $this->container->get(ApiAdminLogService::class);
    }

    /**
     * Connexion réussie en info, ratée en avertissement
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testLogAuthAdmin(): void
    {
        $user = $this->createUser();
        $this->removeLog('auth');

        $this->loggerService->logAuthAdmin($user->getLogin(), 'ip-test', true);
        $this->loggerService->logAuthAdmin($user->getLogin(), 'ip-test', false);
        $entries = $this->readLog('auth');

        $this->assertSame([LogLevel::WARNING, LogLevel::INFO], array_column($entries, 'level'));
        foreach ($entries as $entry) {
            $this->assertStringContainsString($user->getLogin(), $entry['message']);
            $this->assertStringContainsString('ip-test', $entry['message']);
        }
    }

    /**
     * Prise de contrôle d'un compte en avertissement, avec les deux comptes
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testLogSwitchUser(): void
    {
        $user1 = $this->createUser();
        $user2 = $this->createUser();
        $this->removeLog('auth');

        $this->loggerService->logSwitchUser($user1->getLogin(), $user2->getLogin());
        $entry = $this->readLog('auth')[0];
        $this->assertStringContainsString($user1->getLogin(), $entry['message']);
        $this->assertStringContainsString($user2->getLogin(), $entry['message']);
        $this->assertSame(LogLevel::WARNING, $entry['level']);
    }

    /**
     * La locale courante est restaurée après l'écriture d'un log dans la langue du site
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testLogRestoreLocale(): void
    {
        $localeAware = $this->container->get(LocaleAwareInterface::class);

        foreach (['en', 'es'] as $locale) {
            $localeAware->setLocale($locale);
            $this->loggerService->logSwitchUser('user', 'userToSwitch');
            $this->assertSame($locale, $localeAware->getLocale());

            $this->loggerService->logAuthAdmin('user', 'ip-test');
            $this->assertSame($locale, $localeAware->getLocale());

            $this->loggerService->logDoctrine(LoggerService::ACTION_DOCTRINE_REMOVE, 'Entity', 1);
            $this->assertSame($locale, $localeAware->getLocale());
        }
    }

    /**
     * Création en notice, modification en info, suppression en avertissement ; action inconnue ignorée
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testLogDoctrine(): void
    {
        $this->removeLog('doctrine');

        $this->loggerService->logDoctrine(LoggerService::ACTION_DOCTRINE_PERSIST, 'EntityPersist', 1);
        $this->loggerService->logDoctrine(LoggerService::ACTION_DOCTRINE_UPDATE, 'EntityUpdate', 2);
        $this->loggerService->logDoctrine(LoggerService::ACTION_DOCTRINE_REMOVE, 'EntityRemove', 3);
        $this->loggerService->logDoctrine('unknown', 'EntityUnknown', 4);

        $entries = $this->readLog('doctrine');
        $this->assertCount(3, $entries);
        $this->assertSame([LogLevel::WARNING, LogLevel::INFO, LogLevel::NOTICE], array_column($entries, 'level'));
        foreach (['EntityRemove', 'EntityUpdate', 'EntityPersist'] as $index => $entity) {
            $this->assertStringContainsString($entity, $entries[$index]['message']);
        }
        $this->assertStringContainsString('John doe', $entries[0]['message']);
    }

    /**
     * Purges du journal des actions et des notifications en info dans le canal maintenance
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function testLogPurge(): void
    {
        $this->removeLog('maintenance');

        $this->loggerService->logActionLogPurge(12, 365);
        $this->loggerService->logNotificationPurge(0, 30);

        $entries = $this->readLog('maintenance');
        $this->assertSame([LogLevel::INFO, LogLevel::INFO], array_column($entries, 'level'));
        $this->assertStringContainsString('30', $entries[0]['message']);
        $this->assertStringContainsString('12', $entries[1]['message']);
        $this->assertStringContainsString('365', $entries[1]['message']);
    }

    /**
     * Lignes du log du jour d'un canal, plus récentes d'abord
     * @param string $channel
     * @return array<int, array<string, mixed>>
     */
    private function readLog(string $channel): array
    {
        $file = $this->logService->findFile(ApiAdminLogService::encodeId($this->logPath($channel)));
        $this->assertNotNull($file);
        return $this->logService->getEntries($file, null, null, 1, 10)['items'];
    }

    /**
     * @param string $channel
     * @return void
     */
    private function removeLog(string $channel): void
    {
        (new Filesystem())->remove(self::$kernel->getLogDir() . '/' . $this->logPath($channel));
    }

    /**
     * Chemin du log du jour d'un canal, relatif au dossier des logs
     * @param string $channel
     * @return string
     */
    private function logPath(string $channel): string
    {
        return 'cms/' . self::$kernel->getEnvironment() . '/' . $channel . '-' . date('Y-m-d') . '.log';
    }
}
