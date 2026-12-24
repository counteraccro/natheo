/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Libellés et couleurs des fichiers de log : canaux, niveaux et groupes de niveaux
 */
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import type { BadgeTone } from '@/ts/Admin/Ui/Display/UiBadge.type';
import type { AdminLogChannel, AdminLogLevel, AdminLogLevelGroup } from '@/ts/Admin/Api/AdminLog.type';

/** Clé de traduction de chaque canal */
export const LOG_CHANNELS: Record<AdminLogChannel, string> = {
  app: t('log.channel.app'),
  auth: t('log.channel.auth'),
  doctrine: t('log.channel.doctrine'),
  maintenance: t('log.channel.maintenance'),
};

export interface LogLevelGroupDefinition {
  value: AdminLogLevelGroup;
  /** Clé de traduction */
  label: string;
  levels: AdminLogLevel[];
  tone: BadgeTone;
}

/** Groupes du filtre des lignes, du plus grave au moins grave */
export const LOG_LEVEL_GROUPS: LogLevelGroupDefinition[] = [
  {
    value: 'error',
    label: t('log.level_group.error'),
    levels: ['emergency', 'alert', 'critical', 'error'],
    tone: 'danger',
  },
  { value: 'warning', label: t('log.level_group.warning'), levels: ['warning'], tone: 'warning' },
  { value: 'info', label: t('log.level_group.info'), levels: ['notice', 'info'], tone: 'primary' },
  { value: 'debug', label: t('log.level_group.debug'), levels: ['debug'], tone: 'neutral' },
];

/** Clé de traduction de chaque niveau */
export const LOG_LEVELS: Record<AdminLogLevel, string> = {
  emergency: t('log.level.emergency'),
  alert: t('log.level.alert'),
  critical: t('log.level.critical'),
  error: t('log.level.error'),
  warning: t('log.level.warning'),
  notice: t('log.level.notice'),
  info: t('log.level.info'),
  debug: t('log.level.debug'),
};

/**
 * Groupe d'un niveau, débogage pour une ligne sans niveau
 * @param level
 */
export function levelGroupOf(level: AdminLogLevel | null): LogLevelGroupDefinition {
  return LOG_LEVEL_GROUPS.find((group) => level !== null && group.levels.includes(level)) ?? LOG_LEVEL_GROUPS[3];
}
