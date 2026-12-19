<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Erreurs connues d'une tâche en arrière-plan, enregistrées par leur valeur et traduites à la lecture
 */

namespace App\Enum\Admin\System\BackgroundTask;

use Symfony\Component\Translation\TranslatableMessage;

use function Symfony\Component\Translation\t;

enum BackgroundTaskError: string
{
    /**
     * Traitement coupé avec le processus
     */
    case INTERRUPTED = 'background_task.interrupted';

    /**
     * Fichier de sauvegarde impossible à créer ou à écrire
     */
    case BACKUP_NOT_WRITABLE = 'background_task.backup_not_writable';

    /**
     * Message affiché
     * @return TranslatableMessage
     */
    public function label(): TranslatableMessage
    {
        return match ($this) {
            self::INTERRUPTED => t('log.task_error.interrupted', domain: 'log'),
            self::BACKUP_NOT_WRITABLE => t('log.task_error.backup_not_writable', domain: 'log'),
        };
    }
}
