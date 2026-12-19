/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Informations système : lecture, sections affichées, filtre des extensions, commandes et rapport en texte brut
 */
import { computed, ref, shallowRef, type ComputedRef, type Ref, type ShallowRef } from 'vue';
import { notify } from '@/vue/Composables/Global/toast';
import { notifyApiError } from '@/vue/Composables/Global/Api/notifyApiError';
import { copyToClipboard } from '@/vue/Composables/Global/copyToClipboard';
import { formatSize } from '@/vue/Composables/Admin/Screen/screenFormat';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { Translator } from '@/vue/Composables/Admin/useTranslate';
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';
import type { BadgeTone } from '@/ts/Admin/Ui/Display/UiBadge.type';
import type {
  AdminCommandUsage,
  AdminInformationCommand,
  AdminSystemInformation,
  AdminWorkerInformation,
} from '@/ts/Admin/Api/AdminSystemInformation.type';

export interface InformationRow {
  label: string;
  value: string;
  /** Valeur technique, en police à chasse fixe */
  mono?: boolean;
  /** Valeur absente ou sans limite, en couleur atténuée */
  muted?: boolean;
  badge?: BadgeTone;
  /** Lien ouvert dans un nouvel onglet */
  href?: string;
}

export interface InformationSection {
  id: 'natheo' | 'server' | 'database';
  title: string;
  icon: IconName;
  rows: InformationRow[];
  note: string | null;
}

export interface SystemInformationDeps {
  api: ApiClient;
  t: Translator['t'];
  locale: string;
  /** Copie dans le presse-papiers, remplacée dans les tests */
  copy?: (text: string) => Promise<void>;
}

export interface SystemInformation {
  information: ShallowRef<AdminSystemInformation | null>;
  sections: ComputedRef<InformationSection[]>;
  /** Terme de recherche des extensions */
  term: Ref<string>;
  extensions: ComputedRef<string[]>;
  load(): Promise<void>;
  copyReport(): Promise<void>;
}

/** Couleur du badge de chaque état de messenger:consume */
const WORKER_TONES: Record<AdminWorkerInformation['state'], BadgeTone> = {
  active: 'success',
  stopped: 'danger',
  never_started: 'warning',
};

type TasksMode = 'command' | 'visit' | 'none';

/** Ce qui traite les tâches en arrière-plan */
const tasksMode = (worker: AdminWorkerInformation): TasksMode => {
  if (worker.state === 'active') return 'command';
  return worker.visitTasks ? 'visit' : 'none';
};

/**
 * Sections de l'écran, dans l'ordre d'affichage
 * @param info
 * @param t
 * @param locale
 */
export function informationSections(
  info: AdminSystemInformation,
  t: Translator['t'],
  locale: string
): InformationSection[] {
  const unset: InformationRow = { label: '', value: t('info.value.unset'), muted: true };
  const size = (label: string, bytes: number | null): InformationRow =>
    bytes === null
      ? { label, value: t('info.value.unlimited'), muted: true }
      : { label, value: formatSize(bytes, locale) };
  const { host, port } = info.database;

  return [
    {
      id: 'natheo',
      title: t('info.natheo.title'),
      icon: 'globe',
      rows: [
        { label: t('info.natheo.version'), value: info.natheo.version, mono: true },
        {
          label: t('info.natheo.environment'),
          value: t('info.natheo.environment_value', { environment: info.natheo.environment }),
          badge: info.natheo.environment === 'prod' ? 'success' : 'warning',
        },
        { label: t('info.natheo.debug'), value: t('info.natheo.debug_value', { debug: String(info.natheo.debug) }) },
        { label: t('info.natheo.site_url'), value: info.natheo.siteUrl, href: info.natheo.siteUrl },
        { label: t('info.natheo.symfony'), value: info.natheo.symfonyVersion, mono: true },
        {
          label: t('info.natheo.worker'),
          value: t('info.natheo.worker_value', {
            state: info.worker.state,
            date: info.worker.lastSeenAt
              ? new Date(info.worker.lastSeenAt).toLocaleString(locale, { dateStyle: 'short', timeStyle: 'short' })
              : '',
          }),
          badge: info.worker.visitTasks && info.worker.state !== 'active' ? 'neutral' : WORKER_TONES[info.worker.state],
        },
        {
          label: t('info.natheo.tasks'),
          value: t('info.natheo.tasks_value', { mode: tasksMode(info.worker) }),
        },
      ],
      note: null,
    },
    {
      id: 'server',
      title: t('info.server.title'),
      icon: 'server',
      rows: [
        info.webServer === null
          ? { ...unset, label: t('info.server.web_server') }
          : { label: t('info.server.web_server'), value: info.webServer, mono: true },
        { label: t('info.server.php_version'), value: info.php.version, mono: true },
        size(t('info.server.memory_limit'), info.php.memoryLimit),
        info.php.maxExecutionTime === null
          ? { label: t('info.server.max_execution_time'), value: t('info.value.unlimited'), muted: true }
          : {
              label: t('info.server.max_execution_time'),
              value: t('info.server.max_execution_time_value', { seconds: info.php.maxExecutionTime }),
            },
        size(t('info.server.upload_max_filesize'), info.php.uploadMaxFilesize),
        size(t('info.server.post_max_size'), info.php.postMaxSize),
      ],
      note:
        info.php.uploadLimit === null
          ? null
          : t('info.server.upload_note', { size: formatSize(info.php.uploadLimit, locale) }),
    },
    {
      id: 'database',
      title: t('info.database.title'),
      icon: 'database',
      rows: [
        {
          label: t('info.database.platform'),
          value: t('info.database.platform_value', { platform: info.database.platform }),
        },
        { label: t('info.database.version'), value: info.database.serverVersion, mono: true },
        host === null
          ? { ...unset, label: t('info.database.server') }
          : { label: t('info.database.server'), value: port === null ? host : `${host}:${port}`, mono: true },
        { label: t('info.database.name'), value: info.database.name, mono: true },
        { label: t('info.database.table_count'), value: info.database.tableCount.toLocaleString(locale) },
        { label: t('info.database.row_count'), value: info.database.rowCount.toLocaleString(locale) },
        { label: t('info.database.size'), value: formatSize(info.database.size, locale) },
      ],
      note: null,
    },
  ];
}

/**
 * Extensions dont le nom contient le terme, sans tenir compte de la casse
 * @param extensions
 * @param term
 */
export function filterExtensions(extensions: string[], term: string): string[] {
  const needle = term.trim().toLowerCase();
  return needle === '' ? extensions : extensions.filter((name) => name.toLowerCase().includes(needle));
}

/** Couleur du badge de chaque moment de lancement */
export const COMMAND_USAGE_TONES: Record<AdminCommandUsage, BadgeTone> = {
  schedule: 'primary',
  worker: 'success',
  update: 'warning',
  install: 'neutral',
  development: 'neutral',
};

/**
 * Rapport en texte brut, à joindre à un signalement de bug
 * @param sections
 * @param extensions
 * @param commands
 * @param t
 */
export function informationReport(
  sections: InformationSection[],
  extensions: string[],
  commands: AdminInformationCommand[],
  t: Translator['t']
): string {
  const blocks = sections.map((section) =>
    [
      `## ${section.title}`,
      ...section.rows.map((row) => t('info.report.line', { label: row.label, value: row.value })),
    ].join('\n')
  );
  const commandLines = commands.map((command) =>
    t('info.report.line', { label: command.name, value: t('info.commands.usage_value', { usage: command.usage }) })
  );
  return (
    [
      ...blocks,
      `## ${t('info.extensions.title')}\n${extensions.join(', ')}`,
      [`## ${t('info.commands.title')}`, ...commandLines].join('\n'),
    ].join('\n\n') + '\n'
  );
}

/**
 * Crée l'état de l'écran
 * @param deps
 */
export function createSystemInformation(deps: SystemInformationDeps): SystemInformation {
  const { api, t, locale } = deps;
  const copy = deps.copy ?? copyToClipboard;
  const information = shallowRef<AdminSystemInformation | null>(null);
  const term = ref('');
  const sections = computed(() =>
    information.value === null ? [] : informationSections(information.value, t, locale)
  );
  const extensions = computed(() => filterExtensions(information.value?.php.extensions ?? [], term.value));

  return {
    information,
    sections,
    term,
    extensions,
    async load(): Promise<void> {
      try {
        information.value = await api.get<AdminSystemInformation>('/admin/system_information');
      } catch (caught) {
        notifyApiError(caught);
      }
    },
    async copyReport(): Promise<void> {
      if (information.value === null) return;
      try {
        await copy(informationReport(sections.value, information.value.php.extensions, information.value.commands, t));
        notify('success', t('info.screen.copied'));
      } catch {
        notify('danger', t('info.screen.copy_failed'));
      }
    },
  };
}

/**
 * État de l'écran des informations, chargé à l'ouverture
 */
export function useSystemInformation(): SystemInformation {
  const { api, t, bootstrap } = useAdminContext();
  const state = createSystemInformation({ api, t, locale: bootstrap.locale });
  void state.load();
  return state;
}
