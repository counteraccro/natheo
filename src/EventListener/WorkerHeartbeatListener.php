<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Enregistre chaque minute que la commande messenger:consume tourne
 */

namespace App\EventListener;

use App\Repository\Admin\System\WorkerHeartbeatRepository;
use App\Service\Global\WorkerStatus;
use Doctrine\DBAL\Exception;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\Event\WorkerRunningEvent;

#[AsEventListener]
class WorkerHeartbeatListener
{
    private const int INTERVAL = 60;

    private int $recordedAt = 0;

    public function __construct(
        private readonly WorkerHeartbeatRepository $repository,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * @param WorkerRunningEvent $event
     * @return void
     */
    public function __invoke(WorkerRunningEvent $event): void
    {
        $now = $this->clock->now();
        if (
            $now->getTimestamp() - $this->recordedAt < self::INTERVAL ||
            !in_array(WorkerStatus::TRANSPORT, $event->getWorker()->getMetadata()->getTransportNames(), true)
        ) {
            return;
        }
        $this->recordedAt = $now->getTimestamp();
        try {
            $this->repository->record(WorkerStatus::TRANSPORT, $now);
        } catch (Exception $exception) {
            // Le traitement des messages continue sans cette information
            $this->logger->error('Signe de vie de messenger:consume non enregistré : ' . $exception->getMessage());
        }
    }
}
