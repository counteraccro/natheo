<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Transmet les événements des messages d'un passage, sans ceux du processus qui signaleraient messenger:consume
 */

namespace App\Service\Global\BackgroundTask;

use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Messenger\Event\WorkerMessageHandledEvent;
use Symfony\Component\Messenger\Event\WorkerMessageReceivedEvent;
use Symfony\Component\Messenger\Event\WorkerRunningEvent;
use Symfony\Component\Messenger\Event\WorkerStartedEvent;
use Symfony\Component\Messenger\Event\WorkerStoppedEvent;
use Symfony\Component\Messenger\Stamp\TransportMessageIdStamp;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final class VisitTasksDispatcher implements EventDispatcherInterface
{
    private int $handled = 0;

    /**
     * @param EventDispatcherInterface $dispatcher
     * @param VisitTasksState $state
     * @param int $limit nombre de messages après lequel le worker s'arrête
     */
    public function __construct(
        private readonly EventDispatcherInterface $dispatcher,
        private readonly VisitTasksState $state,
        private readonly int $limit,
    ) {}

    /**
     * @param object $event
     * @param string|null $eventName
     * @return object
     */
    public function dispatch(object $event, ?string $eventName = null): object
    {
        if ($event instanceof WorkerRunningEvent) {
            if (!$event->isWorkerIdle() && ++$this->handled >= $this->limit) {
                $event->getWorker()->stop();
            }
            return $event;
        }
        if ($event instanceof WorkerStartedEvent || $event instanceof WorkerStoppedEvent) {
            return $event;
        }
        if ($event instanceof WorkerMessageReceivedEvent) {
            $id = $event->getEnvelope()->last(TransportMessageIdStamp::class)?->getId();
            $this->state->update(['messageId' => $id === null ? null : (string) $id]);
        }
        $event = $this->dispatcher->dispatch($event, $eventName);
        if ($event instanceof WorkerMessageHandledEvent || $event instanceof WorkerMessageFailedEvent) {
            $this->state->update(['messageId' => null]);
        }
        return $event;
    }
}
