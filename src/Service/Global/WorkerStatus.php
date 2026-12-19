<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * État de la commande messenger:consume async, d'après ses signes de vie enregistrés en base
 */

namespace App\Service\Global;

use App\Enum\Admin\System\Information\WorkerState;
use App\Repository\Admin\System\WorkerHeartbeatRepository;
use Psr\Clock\ClockInterface;

readonly class WorkerStatus
{
    public const string TRANSPORT = 'async';

    /**
     * Secondes sans signe de vie avant de considérer la commande arrêtée
     * @var int
     */
    private const int TOLERANCE = 300;

    public function __construct(private WorkerHeartbeatRepository $repository, private ClockInterface $clock) {}

    /**
     * @return array{state: WorkerState, lastSeenAt: ?\DateTimeImmutable}
     */
    public function get(): array
    {
        $seenAt = $this->repository->findSeenAt(self::TRANSPORT);
        $limit = $this->clock->now()->getTimestamp() - self::TOLERANCE;
        $state = match (true) {
            $seenAt === null => WorkerState::NEVER_STARTED,
            $seenAt->getTimestamp() >= $limit => WorkerState::ACTIVE,
            default => WorkerState::STOPPED,
        };
        return ['state' => $state, 'lastSeenAt' => $seenAt];
    }
}
