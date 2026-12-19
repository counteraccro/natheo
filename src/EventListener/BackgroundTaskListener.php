<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Suit chaque message du transport async dans l'historique des tâches
 */

namespace App\EventListener;

use App\Enum\Admin\System\BackgroundTask\BackgroundTaskType;
use App\Enum\Admin\Tools\DatabaseManager\DatabaseManagerData;
use App\Message\Tools\DumpSql;
use App\Messenger\BackgroundTaskException;
use App\Messenger\BackgroundTaskStamp;
use App\Service\Global\BackgroundTask\BackgroundTaskRecorder;
use App\Service\Global\WorkerStatus;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\SendMessageToTransportsEvent;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Messenger\Event\WorkerMessageHandledEvent;
use Symfony\Component\Messenger\Event\WorkerMessageReceivedEvent;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Mime\Email;

final readonly class BackgroundTaskListener
{
    public function __construct(private BackgroundTaskRecorder $recorder) {}

    /**
     * @param SendMessageToTransportsEvent $event
     * @return void
     */
    #[AsEventListener]
    public function onSent(SendMessageToTransportsEvent $event): void
    {
        $envelope = $event->getEnvelope();
        if (
            !array_key_exists(WorkerStatus::TRANSPORT, $event->getSenders()) ||
            $envelope->last(BackgroundTaskStamp::class) !== null
        ) {
            return;
        }
        $message = $envelope->getMessage();
        $id = match (true) {
            $message instanceof SendEmailMessage => $this->recorder->create(
                BackgroundTaskType::EMAIL,
                $message->getMessage() instanceof Email ? $message->getMessage()->getSubject() : null,
            ),
            $message instanceof DumpSql => $this->recorder->create(
                BackgroundTaskType::DATABASE_BACKUP,
                ($message->getOptions()['filename'] ?? '') . DatabaseManagerData::FILE_DUMP_EXTENSION->value,
            ),
            default => $this->recorder->create(BackgroundTaskType::OTHER, $message::class),
        };
        if ($id !== null) {
            $event->setEnvelope($envelope->with(new BackgroundTaskStamp($id)));
        }
    }

    /**
     * @param WorkerMessageReceivedEvent $event
     * @return void
     */
    #[AsEventListener]
    public function onReceived(WorkerMessageReceivedEvent $event): void
    {
        $this->recorder->start($this->getTaskId($event->getEnvelope()));
    }

    /**
     * @param WorkerMessageHandledEvent $event
     * @return void
     */
    #[AsEventListener]
    public function onHandled(WorkerMessageHandledEvent $event): void
    {
        $this->recorder->succeed($this->getTaskId($event->getEnvelope()));
    }

    /**
     * Après le choix d'un nouvel essai (100)
     * @param WorkerMessageFailedEvent $event
     * @return void
     */
    #[AsEventListener]
    public function onFailed(WorkerMessageFailedEvent $event): void
    {
        $exception = $event->getThrowable();
        if ($exception instanceof HandlerFailedException) {
            $exception = array_values($exception->getWrappedExceptions())[0] ?? $exception;
        }
        $this->recorder->fail(
            $this->getTaskId($event->getEnvelope()),
            $exception instanceof BackgroundTaskException ? $exception->error : $exception->getMessage(),
            $event->willRetry(),
        );
    }

    /**
     * @param Envelope $envelope
     * @return int|null null pour un message mis en file avant l'historique
     */
    private function getTaskId(Envelope $envelope): ?int
    {
        return $envelope->last(BackgroundTaskStamp::class)?->taskId;
    }
}
