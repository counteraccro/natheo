<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Prévient l'auteur d'une sauvegarde en échec définitif, erreur ou interruption
 */

namespace App\EventListener;

use App\Entity\Admin\System\User;
use App\Enum\Admin\Global\Notification\Notification;
use App\Enum\Admin\Tools\DatabaseManager\DatabaseManagerData;
use App\Message\Tools\DumpSql;
use App\Messenger\BackgroundTaskStamp;
use App\Service\Admin\NotificationService;
use App\Service\Global\BackgroundTask\BackgroundTaskRecorder;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;

/**
 * Après le choix d'un nouvel essai (100)
 */
#[AsEventListener(priority: -10)]
final readonly class DumpSqlFailureListener
{
    public function __construct(
        private NotificationService $notificationService,
        private BackgroundTaskRecorder $recorder,
        private LoggerInterface $logger,
    ) {}

    /**
     * @param WorkerMessageFailedEvent $event
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function __invoke(WorkerMessageFailedEvent $event): void
    {
        $message = $event->getEnvelope()->getMessage();
        if (!($message instanceof DumpSql) || $event->willRetry()) {
            return;
        }
        $exception = $event->getThrowable();
        $this->logger->error($exception->getMessage(), ['exception' => $exception]);

        $user = $this->notificationService->findOneById(User::class, $message->getUserId());
        // Compte supprimé depuis la demande
        if ($user === null) {
            return;
        }
        $label = $this->recorder->getLabel($event->getEnvelope()->last(BackgroundTaskStamp::class)?->taskId);
        $this->notificationService->add($user, Notification::DUMP_SQL_ERROR->value, [
            'file' =>
                $label ?? ($message->getOptions()['filename'] ?? '') . DatabaseManagerData::FILE_DUMP_EXTENSION->value,
        ]);
    }
}
