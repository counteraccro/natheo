<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tâches en arrière-plan traitées pendant une visite, sur la file et la base de test
 */

namespace App\Tests\Service\Global\BackgroundTask;

use App\Dto\Global\PurgeResult;
use App\Entity\Admin\Notification;
use App\Entity\Admin\System\BackgroundTask;
use App\Entity\Admin\System\WorkerHeartbeat;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskError;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskSource;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskStatus;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskType;
use App\Message\Tools\DumpSql;
use App\Repository\Admin\System\WorkerHeartbeatRepository;
use App\Service\Global\BackgroundTask\BackgroundTaskRecorder;
use App\Service\Global\BackgroundTask\MaintenancePurges;
use App\Service\Global\BackgroundTask\NeutralContext;
use App\Service\Global\BackgroundTask\VisitTasks;
use App\Service\Global\BackgroundTask\VisitTasksState;
use App\Service\Global\WorkerStatus;
use App\Tests\AppWebTestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Component\Messenger\Stamp\TransportMessageIdStamp;
use Symfony\Component\Messenger\Transport\TransportInterface;
use Symfony\Component\Translation\LocaleSwitcher;

class VisitTasksTest extends AppWebTestCase
{
    private VisitTasksState $state;

    private MockClock $clock;

    /**
     * Messages reçus par le bus de test
     * @var object[]
     */
    private array $handled = [];

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();
        (new Filesystem())->remove($this->getStateFile());
        $this->state = new VisitTasksState($this->getStateFile());
        $this->clock = new MockClock('now', 'UTC');
    }

    /**
     * @return void
     */
    protected function tearDown(): void
    {
        $this->state->release();
        (new Filesystem())->remove([
            $this->getStateFile(),
            rtrim(self::getContainer()->getParameter('app.dump_directory'), '/'),
        ]);
        parent::tearDown();
    }

    /**
     * Commande absente : la sauvegarde est faite, suivie dans l'historique, sans signe de vie de la commande
     * @return void
     */
    public function testRun(): void
    {
        $this->dispatchDump('visite');
        $this->assertSame(BackgroundTaskStatus::WAITING, $this->getTasks()[0]->getStatus());

        $this->createVisitTasks(realBus: true)->run();

        $this->assertFileExists(self::getContainer()->getParameter('app.dump_directory') . 'visite.sql');
        $task = $this->getTasks()[0];
        $this->assertSame(
            [BackgroundTaskType::DATABASE_BACKUP, 'visite.sql', BackgroundTaskStatus::SUCCESS, 1],
            [$task->getType(), $task->getLabel(), $task->getStatus(), $task->getAttempts()],
        );
        $this->assertSame(BackgroundTaskSource::VISIT, $task->getSource());
        $this->assertNotNull($task->getFinishedAt());
        $this->assertSame([], $this->em->getRepository(WorkerHeartbeat::class)->findAll());
        $this->assertNull($this->state->read()['messageId']);
    }

    /**
     * Commande active, mécanisme coupé, site non installé ou verrou déjà pris : aucun traitement
     * @return void
     */
    public function testNothingHandled(): void
    {
        $this->dispatchDump('attente');
        $this->createVisitTasks(enabled: false)->run(true);
        $this->createVisitTasks(installed: false)->run(true);

        $other = new VisitTasksState($this->getStateFile());
        $this->assertTrue($other->acquire());
        $this->createVisitTasks()->run(true);
        $other->release();

        self::getContainer()
            ->get(WorkerHeartbeatRepository::class)
            ->record('async', $this->clock->now());
        $this->createVisitTasks()->run(true);

        $this->assertSame([], $this->handled);
        $this->assertSame(BackgroundTaskStatus::WAITING, $this->getTasks()[0]->getStatus());
    }

    /**
     * Un passage toutes les trente secondes, sauf demande immédiate
     * @return void
     */
    public function testInterval(): void
    {
        $visitTasks = $this->createVisitTasks();
        $this->assertTrue($visitTasks->isDue());
        $visitTasks->run();
        $this->assertFalse($visitTasks->isDue());
        $ranAt = $this->state->read()['ranAt'];

        $this->clock->sleep(10);
        $visitTasks->run();
        $this->assertSame($ranAt, $this->state->read()['ranAt']);
        $visitTasks->expedite();
        $this->assertTrue($visitTasks->isDue());
        $visitTasks->run();
        $this->assertSame($ranAt + 10, $this->state->read()['ranAt']);

        $this->clock->sleep(30);
        $this->assertTrue($visitTasks->isDue());
    }

    /**
     * Le passage s'arrête à sa limite, le suivant prend le reste
     * @return void
     */
    public function testLimit(): void
    {
        for ($i = 0; $i < VisitTasks::MAX_TASKS + 2; $i++) {
            $this->dispatchDump('limite-' . $i);
        }
        $visitTasks = $this->createVisitTasks();
        $visitTasks->run(true);
        $this->assertCount(VisitTasks::MAX_TASKS, $this->handled);
        $visitTasks->run(true);
        $this->assertCount(VisitTasks::MAX_TASKS + 2, $this->handled);
    }

    /**
     * Une erreur garde les nouveaux essais de Messenger, l'historique donne l'erreur
     * @return void
     */
    public function testRetry(): void
    {
        $this->dispatchDump('erreur');
        $this->createVisitTasks(error: new \RuntimeException('serveur absent'))->run(true);

        $task = $this->getTasks()[0];
        $this->assertSame(
            [BackgroundTaskStatus::RETRYING, 'serveur absent', 1],
            [$task->getStatus(), $task->getError(), $task->getAttempts()],
        );
        $this->assertNull($this->state->read()['messageId']);
        $this->assertSame(0, $this->getTransport('failed')->getMessageCount());
        $this->assertSame(1, $this->countMessages('async'));
    }

    /**
     * Un message coupé avec le processus passe en échec sans nouvel essai, son auteur est prévenu
     * @return void
     */
    public function testInterrupted(): void
    {
        $this->dispatchDump('coupee');
        $envelope = [...$this->getTransport('async')->get()][0];
        $this->state->acquire();
        $this->state->update(['messageId' => (string) $envelope->last(TransportMessageIdStamp::class)?->getId()]);
        $this->state->release();

        $this->createVisitTasks()->run(true);

        $this->assertSame([], $this->handled);
        $task = $this->getTasks()[0];
        $this->assertSame(BackgroundTaskStatus::FAILED, $task->getStatus());
        $this->assertSame(BackgroundTaskError::INTERRUPTED->value, $task->getError());
        $this->assertSame(0, $this->countMessages('async'));
        $this->assertSame(1, $this->countMessages('failed'));
        $this->assertNull($this->state->read()['messageId']);
        $notifications = $this->em->getRepository(Notification::class)->findAll();
        $this->assertCount(1, $notifications);
        $this->assertStringContainsString('coupee.sql', (string) $notifications[0]->getParameters());
    }

    /**
     * Une sauvegarde en échec va dans la file des échecs même si son auteur a été supprimé
     * @return void
     */
    public function testFailureWithoutUser(): void
    {
        $directory = self::getContainer()->getParameter('app.dump_directory');
        (new Filesystem())->remove($directory);
        (new Filesystem())->dumpFile(rtrim($directory, '/'), '');
        $this->dispatchDump('orpheline', 999999);

        $this->createVisitTasks(realBus: true)->run(true);

        $task = $this->getTasks()[0];
        $this->assertSame(
            [BackgroundTaskStatus::FAILED, BackgroundTaskError::BACKUP_NOT_WRITABLE->value],
            [$task->getStatus(), $task->getError()],
        );
        $this->assertSame([0, 1], [$this->countMessages('async'), $this->countMessages('failed')]);
        $this->assertNull($this->state->read()['messageId']);
        $this->assertSame([], $this->em->getRepository(Notification::class)->findAll());
    }

    /**
     * Une sauvegarde réussie reste réussie si son auteur a été supprimé
     * @return void
     */
    public function testSuccessWithoutUser(): void
    {
        $this->dispatchDump('orpheline', 999999);
        $this->createVisitTasks(realBus: true)->run(true);

        $this->assertSame(BackgroundTaskStatus::SUCCESS, $this->getTasks()[0]->getStatus());
    }

    /**
     * L'historique donne le nom du fichier écrit, pas celui demandé
     * @return void
     */
    public function testWrittenFileName(): void
    {
        $directory = self::getContainer()->getParameter('app.dump_directory');
        (new Filesystem())->dumpFile($directory . 'double.sql.part', '');
        $this->dispatchDump('double');
        $this->createVisitTasks(realBus: true)->run(true);

        $this->assertFileExists($directory . 'double-2.sql');
        $this->assertSame('double-2.sql', $this->getTasks()[0]->getLabel());
    }

    /**
     * Le traitement ne voit ni la requête, ni la langue du visiteur, rétablies ensuite
     * @return void
     */
    public function testNeutralContext(): void
    {
        $requestStack = self::getContainer()->get(RequestStack::class);
        $localeSwitcher = self::getContainer()->get(LocaleSwitcher::class);
        $request = new Request();
        $requestStack->push($request);
        $localeSwitcher->setLocale('es');

        self::getContainer()
            ->get(NeutralContext::class)
            ->run(function () use ($requestStack, $localeSwitcher): void {
                $this->assertNull($requestStack->getCurrentRequest());
                $this->assertSame('fr', $localeSwitcher->getLocale());
            });

        $this->assertSame($request, $requestStack->getCurrentRequest());
        $this->assertSame('es', $localeSwitcher->getLocale());
        $localeSwitcher->setLocale('fr');
    }

    /**
     * Purges une fois par jour, après les tâches
     * @return void
     */
    public function testPurges(): void
    {
        $old = $this->createBackgroundTask(['createdAt' => new \DateTimeImmutable('-100 days')])->getId();
        $visitTasks = $this->createVisitTasks();
        $visitTasks->run(true);

        $types = array_map(fn(BackgroundTask $task) => $task->getType(), $this->getTasks());
        $this->assertContains(BackgroundTaskType::BACKGROUND_TASK_PURGE, $types);
        $this->assertNull($this->em->find(BackgroundTask::class, $old));

        $count = count($types);
        $visitTasks->run(true);
        $this->assertCount($count, $this->getTasks());
        $this->clock->sleep(86400);
        $visitTasks->run(true);
        $this->assertGreaterThan($count, count($this->getTasks()));
    }

    /**
     * Une purge en erreur est journalisée, les suivantes sont faites et le verrou est libéré
     * @return void
     */
    public function testErrorIsLogged(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');
        $purges = $this->createMock(MaintenancePurges::class);
        $purges->method('purgeActionLog')->willThrowException(new \RuntimeException('purge'));
        $purges->expects($this->once())->method('purgeNotifications')->willReturn(new PurgeResult(0, 0));
        $purges->expects($this->once())->method('purgeBackgroundTasks')->willReturn(new PurgeResult(0, 0));

        $this->createVisitTasks(logger: $logger, purges: $purges)->run(true);
        $this->assertTrue($this->state->acquire());
    }

    /**
     * @param bool $realBus faux pour compter les messages sans les traiter
     * @param bool $enabled
     * @param bool $installed
     * @param \Throwable|null $error lancée par le bus de test
     * @param LoggerInterface $logger
     * @param MaintenancePurges|null $purges
     * @return VisitTasks
     */
    private function createVisitTasks(
        bool $realBus = false,
        bool $enabled = true,
        bool $installed = true,
        ?\Throwable $error = null,
        LoggerInterface $logger = new NullLogger(),
        ?MaintenancePurges $purges = null,
    ): VisitTasks {
        $container = self::getContainer();
        $bus = $this->createStub(MessageBusInterface::class);
        $bus->method('dispatch')->willReturnCallback(function (Envelope $envelope) use ($error): Envelope {
            $this->handled[] = $envelope->getMessage();
            if ($error !== null) {
                throw $error;
            }
            return $envelope->with(new HandledStamp(null, 'test'));
        });
        return new VisitTasks(
            $installed,
            $enabled,
            $this->state,
            new WorkerStatus($container->get(WorkerHeartbeatRepository::class), $this->clock),
            $container->get(NeutralContext::class),
            $container->get(BackgroundTaskRecorder::class),
            $purges ?? $container->get(MaintenancePurges::class),
            $this->getTransport('async'),
            $realBus ? $container->get(MessageBusInterface::class) : $bus,
            $container->get('event_dispatcher'),
            $this->clock,
            $logger,
        );
    }

    /**
     * @param string $name
     * @param int|null $userId auteur, un nouveau compte par défaut
     * @return void
     */
    private function dispatchDump(string $name, ?int $userId = null): void
    {
        $userId ??= (int) $this->createUserSuperAdmin()->getId();
        self::getContainer()
            ->get(MessageBusInterface::class)
            ->dispatch(
                new DumpSql(
                    ['filename' => $name, 'all' => false, 'tables' => ['api_token'], 'data' => 'table'],
                    $userId,
                ),
            );
    }

    /**
     * @param string $name
     * @return TransportInterface
     */
    private function getTransport(string $name): TransportInterface
    {
        return self::getContainer()->get('messenger.transport.' . $name);
    }

    /**
     * Messages d'une file, ceux d'un nouvel essai à venir compris
     * @param string $name
     * @return int
     */
    private function countMessages(string $name): int
    {
        return (int) $this->em
            ->getConnection()
            ->fetchOne('SELECT COUNT(*) FROM messenger_messages WHERE queue_name = ?', [
                $name === 'async' ? 'default' : $name,
            ]);
    }

    /**
     * @return BackgroundTask[]
     */
    private function getTasks(): array
    {
        $this->em->clear();
        return $this->em->getRepository(BackgroundTask::class)->findBy([], ['id' => 'ASC']);
    }

    /**
     * @return string
     */
    private function getStateFile(): string
    {
        return self::getContainer()->getParameter('app.visit_tasks.state_file');
    }
}
