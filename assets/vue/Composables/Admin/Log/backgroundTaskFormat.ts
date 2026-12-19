/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Libellés des tâches en arrière-plan : types, états, origine et durée
 */
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import type { BadgeTone } from '@/ts/Admin/Ui/Display/UiBadge.type';
import type { Translator } from '@/vue/Composables/Admin/useTranslate';
import type {
  AdminBackgroundTask,
  BackgroundTaskStatusSlug,
  BackgroundTaskTypeSlug,
} from '@/ts/Admin/Api/AdminBackgroundTask.type';

/** Types dans l'ordre du filtre, avec leur clé de traduction */
export const TASK_TYPES: { value: BackgroundTaskTypeSlug; label: string }[] = [
  { value: 'email', label: t('log.task_type.email') },
  { value: 'database_backup', label: t('log.task_type.database_backup') },
  { value: 'action_log_purge', label: t('log.task_type.action_log_purge') },
  { value: 'notification_purge', label: t('log.task_type.notification_purge') },
  { value: 'background_task_purge', label: t('log.task_type.background_task_purge') },
  { value: 'other', label: t('log.task_type.other') },
];

/** États dans l'ordre du filtre, avec leur clé de traduction et leur couleur */
export const TASK_STATUSES: { value: BackgroundTaskStatusSlug; label: string; tone: BadgeTone }[] = [
  { value: 'waiting', label: t('log.task_status.waiting'), tone: 'neutral' },
  { value: 'running', label: t('log.task_status.running'), tone: 'primary' },
  { value: 'retrying', label: t('log.task_status.retrying'), tone: 'warning' },
  { value: 'success', label: t('log.task_status.success'), tone: 'success' },
  { value: 'failed', label: t('log.task_status.failed'), tone: 'danger' },
];

const SOURCES = { command: t('log.task_source.command'), visit: t('log.task_source.visit') };

/**
 * Nom du type d'une tâche
 * @param type
 * @param translate
 */
export function taskTypeLabel(type: string, translate: Translator['t']): string {
  const known = TASK_TYPES.find((item) => item.value === type);
  return known ? translate(known.label) : type;
}

/**
 * Nom et couleur de l'état d'une tâche
 * @param status
 * @param translate
 */
export function taskStatus(status: string, translate: Translator['t']): { label: string; tone: BadgeTone } {
  const known = TASK_STATUSES.find((item) => item.value === status);
  return known ? { label: translate(known.label), tone: known.tone } : { label: status, tone: 'neutral' };
}

/**
 * Ce qui a traité la tâche, un tiret tant qu'elle n'a pas commencé
 * @param source
 * @param translate
 */
export function taskSourceLabel(source: AdminBackgroundTask['source'], translate: Translator['t']): string {
  return source === null ? '–' : translate(SOURCES[source]);
}

/**
 * Durée du dernier essai, en minutes et secondes
 * @param duration secondes
 * @param translate
 */
export function taskDuration(duration: number | null, translate: Translator['t']): string {
  if (duration === null) return translate(t('log.tasks.duration_none'));
  if (duration === 0) return translate(t('log.tasks.duration_short'));
  return translate(t('log.tasks.duration_value'), { minutes: Math.floor(duration / 60), seconds: duration % 60 });
}
