<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Dernier signe de vie de la commande qui traite les messages d'un transport
 */

namespace App\Entity\Admin\System;

use App\Repository\Admin\System\WorkerHeartbeatRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WorkerHeartbeatRepository::class)]
#[ORM\Table(name: 'worker_heartbeat')]
class WorkerHeartbeat
{
    public function __construct(
        #[ORM\Id] #[ORM\Column(length: 100)] private string $transport,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)] private \DateTimeImmutable $seenAt,
    ) {}

    /**
     * @return string
     */
    public function getTransport(): string
    {
        return $this->transport;
    }

    /**
     * @return \DateTimeImmutable
     */
    public function getSeenAt(): \DateTimeImmutable
    {
        return $this->seenAt;
    }
}
