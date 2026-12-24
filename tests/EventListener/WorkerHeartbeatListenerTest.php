<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Signe de vie de messenger:consume
 */

namespace App\Tests\EventListener;

use App\EventListener\WorkerHeartbeatListener;
use App\Repository\Admin\System\WorkerHeartbeatRepository;
use Doctrine\DBAL\Exception\InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Messenger\Event\WorkerRunningEvent;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Messenger\Worker;

class WorkerHeartbeatListenerTest extends TestCase
{
    /**
     * Enregistré au démarrage puis une fois par minute
     * @return void
     */
    public function testRecordedOncePerMinute(): void
    {
        $clock = new MockClock('2026-12-18 10:00:00');
        $repository = $this->createMock(WorkerHeartbeatRepository::class);
        $repository->expects($this->exactly(2))->method('record')->with('async');
        $listener = new WorkerHeartbeatListener($repository, $clock, new NullLogger());

        $event = $this->createEvent('async');
        $listener($event);
        $clock->sleep(30);
        $listener($event);
        $clock->sleep(31);
        $listener($event);
    }

    /**
     * Autre transport ignoré
     * @return void
     */
    public function testOtherTransport(): void
    {
        $repository = $this->createMock(WorkerHeartbeatRepository::class);
        $repository->expects($this->never())->method('record');
        (new WorkerHeartbeatListener($repository, new MockClock(), new NullLogger()))($this->createEvent('failed'));
    }

    /**
     * Base en erreur : journalisée, le traitement des messages continue
     * @return void
     */
    public function testDatabaseError(): void
    {
        $repository = $this->createStub(WorkerHeartbeatRepository::class);
        $repository->method('record')->willThrowException(new InvalidArgumentException('table absente'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');
        (new WorkerHeartbeatListener($repository, new MockClock(), $logger))($this->createEvent('async'));
    }

    /**
     * @param string $transport
     * @return WorkerRunningEvent
     */
    private function createEvent(string $transport): WorkerRunningEvent
    {
        $worker = new Worker([$transport => new InMemoryTransport()], new MessageBus(), new EventDispatcher());
        return new WorkerRunningEvent($worker, true);
    }
}
