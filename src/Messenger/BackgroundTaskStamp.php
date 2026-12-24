<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rattache un message à sa ligne de l'historique des tâches
 */

namespace App\Messenger;

use Symfony\Component\Messenger\Stamp\StampInterface;

final readonly class BackgroundTaskStamp implements StampInterface
{
    /**
     * @param int $taskId
     */
    public function __construct(public int $taskId) {}
}
