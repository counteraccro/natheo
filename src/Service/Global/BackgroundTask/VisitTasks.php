<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Traite les tâches en attente pendant une visite, quand messenger:consume ne tourne pas
 */

namespace App\Service\Global\BackgroundTask;

use App\Enum\Admin\System\BackgroundTask\BackgroundTaskError;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskSource;
use App\Enum\Admin\System\Information\WorkerState;
use App\Messenger\BackgroundTaskException;
use App\Service\Global\WorkerStatus;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Transport\Receiver\ListableReceiverInterface;
use Symfony\Component\Messenger\Transport\Receiver\ReceiverInterface;
use Symfony\Component\Messenger\Worker;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

class VisitTasks
{
    /**
     * Secondes entre deux passages
     */
    private const int INTERVAL = 30;

    /**
     * Nombre de tâches d'un passage
     */
    public const int MAX_TASKS = 10;

    /**
     * Secondes après lesquelles un passage ne commence plus de tâche
     */
    private const int MAX_DURATION = 20;

    /**
     * Secondes entre deux purges
     */
    private const int PURGE_INTERVAL = 86400;

    public function __construct(
        #[Autowire('%app.installed%')] private readonly bool $installed,
        #[Autowire('%app.visit_tasks.enabled%')] private readonly bool $enabled,
        private readonly VisitTasksState $state,
        private readonly WorkerStatus $workerStatus,
        private readonly NeutralContext $context,
        private readonly BackgroundTaskRecorder $recorder,
        private readonly MaintenancePurges $purges,
        #[Autowire(service: 'messenger.transport.async')] private readonly ReceiverInterface $receiver,
        #[Autowire(service: 'messenger.routable_message_bus')] private readonly MessageBusInterface $bus,
        private readonly EventDispatcherInterface $dispatcher,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->installed && $this->enabled;
    }

    /**
     * Vrai quand le dernier passage est assez ancien, sans lire la base
     * @return bool
     */
    public function isDue(): bool
    {
        return $this->isEnabled() && $this->now() - $this->state->read()['ranAt'] >= self::INTERVAL;
    }

    /**
     * Demande un passage à la prochaine occasion, sans attendre l'intervalle
     * @return void
     */
    public function expedite(): void
    {
        if ($this->isEnabled() && $this->state->acquire()) {
            $this->state->update(['ranAt' => 0]);
            $this->state->release();
        }
    }

    /**
     * Fait un passage, sauf si un autre est en cours ou si messenger:consume tourne
     * @param bool $force sans tenir compte de l'intervalle
     * @return void
     */
    public function run(bool $force = false): void
    {
        if (!$this->isEnabled() || (!$force && !$this->isDue()) || !$this->state->acquire()) {
            return;
        }
        try {
            $this->state->update(['ranAt' => $this->now()]);
            if ($this->workerStatus->get()['state'] === WorkerState::ACTIVE) {
                return;
            }
            ignore_user_abort(true);
            if (function_exists('set_time_limit')) {
                @set_time_limit(0);
            }
            $this->context->run(
                fn() => $this->recorder->runAs(BackgroundTaskSource::VISIT, function (): void {
                    $this->failInterruptedMessage();
                    $this->consume();
                    $this->purge();
                }),
            );
        } catch (\Throwable $exception) {
            $this->logError($exception);
        } finally {
            $this->state->release();
        }
    }

    /**
     * @return void
     */
    private function consume(): void
    {
        $worker = new Worker(
            [WorkerStatus::TRANSPORT => $this->receiver],
            $this->bus,
            new VisitTasksDispatcher($this->dispatcher, $this->state, self::MAX_TASKS),
            $this->logger,
        );
        $worker->run(['stop_when_empty' => true, 'time_limit' => self::MAX_DURATION]);
    }

    /**
     * Met en échec sans nouvel essai le message dont le traitement a été coupé avec le processus
     * @return void
     */
    private function failInterruptedMessage(): void
    {
        $id = $this->state->read()['messageId'];
        if ($id === null) {
            return;
        }
        // Oublié d'abord, pour qu'une erreur ici ne bloque pas les passages suivants
        $this->state->update(['messageId' => null]);
        $envelope = $this->receiver instanceof ListableReceiverInterface ? $this->receiver->find($id) : null;
        if ($envelope === null) {
            return;
        }
        $this->dispatcher->dispatch(
            new WorkerMessageFailedEvent(
                $envelope,
                WorkerStatus::TRANSPORT,
                new BackgroundTaskException(
                    BackgroundTaskError::INTERRUPTED,
                    'Traitement interrompu par le serveur (durée ou mémoire maximale dépassée)',
                ),
            ),
        );
        $this->receiver->reject($envelope);
    }

    /**
     * Purges du jour, chacune faite même si une autre échoue
     * @return void
     */
    private function purge(): void
    {
        if ($this->now() - $this->state->read()['purgedAt'] < self::PURGE_INTERVAL) {
            return;
        }
        $this->state->update(['purgedAt' => $this->now()]);
        $purges = [
            $this->purges->purgeActionLog(...),
            $this->purges->purgeNotifications(...),
            $this->purges->purgeBackgroundTasks(...),
        ];
        foreach ($purges as $purge) {
            try {
                $purge();
            } catch (\Throwable $exception) {
                $this->logError($exception);
            }
        }
    }

    /**
     * @param \Throwable $exception
     * @return void
     */
    private function logError(\Throwable $exception): void
    {
        $this->logger->error('Tâches en arrière-plan pendant une visite : ' . $exception->getMessage(), [
            'exception' => $exception,
        ]);
    }

    /**
     * @return int
     */
    private function now(): int
    {
        return $this->clock->now()->getTimestamp();
    }
}
