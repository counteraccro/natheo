/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource AdminBackgroundTask de l'API v2 (GET /admin/background_tasks)
 */

export type BackgroundTaskStatusSlug = 'waiting' | 'running' | 'retrying' | 'success' | 'failed';

export type BackgroundTaskTypeSlug =
  'email' | 'database_backup' | 'action_log_purge' | 'notification_purge' | 'background_task_purge' | 'other';

export interface AdminBackgroundTask {
  id: number;
  type: BackgroundTaskTypeSlug;
  /** Objet de l'email, nom du fichier ou nom de la tâche */
  label: string;
  status: BackgroundTaskStatusSlug;
  /** Null tant que la tâche n'a pas commencé */
  source: 'command' | 'visit' | null;
  attempts: number;
  /** Message de la dernière erreur */
  error: string | null;
  createdAt: string;
  startedAt: string | null;
  finishedAt: string | null;
  /** Secondes du dernier essai, null s'il n'est pas terminé */
  duration: number | null;
}
