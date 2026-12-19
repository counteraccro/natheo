<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Échec sans nouvel essai d'une tâche en arrière-plan, pour une erreur connue
 */

namespace App\Messenger;

use App\Enum\Admin\System\BackgroundTask\BackgroundTaskError;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

final class BackgroundTaskException extends UnrecoverableMessageHandlingException
{
    /**
     * @param BackgroundTaskError $error
     * @param string $message détail technique, pour les logs
     * @param \Throwable|null $previous
     */
    public function __construct(
        public readonly BackgroundTaskError $error,
        string $message,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, previous: $previous);
    }
}
