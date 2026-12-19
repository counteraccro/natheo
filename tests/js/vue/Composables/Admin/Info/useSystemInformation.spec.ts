import { beforeEach, describe, expect, it, vi } from 'vitest';
import {
  createSystemInformation,
  filterExtensions,
  informationReport,
  informationSections,
} from '@/vue/Composables/Admin/Info/useSystemInformation';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import * as toast from '@/vue/Composables/Global/toast';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminSystemInformation } from '@/ts/Admin/Api/AdminSystemInformation.type';

const INFO: AdminSystemInformation = {
  natheo: {
    version: '2.1.0',
    symfonyVersion: '8.2.0',
    environment: 'prod',
    debug: false,
    siteUrl: 'https://exemple.fr',
  },
  php: {
    version: '8.4.12',
    memoryLimit: 536870912,
    uploadMaxFilesize: 67108864,
    postMaxSize: 8388608,
    uploadLimit: 8388608,
    maxExecutionTime: 30,
    extensions: ['Core', 'intl', 'pdo_mysql', 'Zend OPcache'],
  },
  webServer: 'nginx/1.27.3',
  database: {
    platform: 'postgresql',
    serverVersion: '16.6',
    host: 'db',
    port: 5432,
    name: 'natheo',
    tableCount: 31,
    rowCount: 12480,
    size: 3145728,
  },
  commands: [
    { name: 'natheo:action-log:purge', description: 'Supprime les anciennes actions.', usage: 'schedule' },
    { name: 'messenger:consume async', description: 'Traite les tâches.', usage: 'worker' },
  ],
  worker: { state: 'active', lastSeenAt: '2026-12-18T09:00:00+00:00', visitTasks: false },
};

/** Traducteur de test : la clé suivie de ses paramètres */
const t = (key: string, params?: Record<string, string | number>): string =>
  params ? `${key}(${Object.values(params).join('|')})` : key;

const rowOf = (info: AdminSystemInformation, label: string) =>
  informationSections(info, t, 'fr')
    .flatMap((section) => section.rows)
    .find((row) => row.label === label);

describe('informationSections', () => {
  it('donne les trois sections dans leur ordre', () => {
    expect(informationSections(INFO, t, 'fr').map((section) => section.id)).toEqual(['natheo', 'server', 'database']);
  });

  it("marque l'environnement de production et formate les tailles", () => {
    expect(rowOf(INFO, 'info.natheo.environment')).toMatchObject({ badge: 'success' });
    expect(rowOf({ ...INFO, natheo: { ...INFO.natheo, environment: 'dev' } }, 'info.natheo.environment')).toMatchObject(
      { badge: 'warning' }
    );
    expect(rowOf(INFO, 'info.server.memory_limit')?.value).toMatch(/512/);
  });

  it('marque l’état de messenger:consume et la date de son arrêt', () => {
    expect(rowOf(INFO, 'info.natheo.worker')).toMatchObject({ badge: 'success' });
    const stopped = rowOf({ ...INFO, worker: { ...INFO.worker, state: 'stopped' } }, 'info.natheo.worker');
    expect(stopped?.badge).toBe('danger');
    expect(stopped?.value).toMatch(/stopped\|18\/12\/2026/);
    const never = rowOf(
      { ...INFO, worker: { state: 'never_started', lastSeenAt: null, visitTasks: false } },
      'info.natheo.worker'
    );
    expect(never).toMatchObject({ badge: 'warning', value: 'info.natheo.worker_value(never_started|)' });
  });

  it('dit ce qui traite les tâches en arrière-plan', () => {
    const tasks = (worker: Partial<AdminSystemInformation['worker']>) =>
      rowOf({ ...INFO, worker: { ...INFO.worker, ...worker } }, 'info.natheo.tasks');
    expect(tasks({})?.value).toBe('info.natheo.tasks_value(command)');
    expect(tasks({ state: 'stopped' })?.value).toBe('info.natheo.tasks_value(none)');
    expect(tasks({ state: 'stopped', visitTasks: true })?.value).toBe('info.natheo.tasks_value(visit)');
    const stopped = { ...INFO, worker: { ...INFO.worker, state: 'stopped' as const, visitTasks: true } };
    expect(rowOf(stopped, 'info.natheo.worker')?.badge).toBe('neutral');
  });

  it('rapporte la plus petite taille d’envoi dans la note', () => {
    const server = informationSections(INFO, t, 'fr')[1];
    expect(server.note).toMatch(/^info\.server\.upload_note\(8/);
  });

  it('montre les valeurs absentes et sans limite', () => {
    const info: AdminSystemInformation = {
      ...INFO,
      php: {
        ...INFO.php,
        memoryLimit: null,
        maxExecutionTime: null,
        uploadMaxFilesize: null,
        postMaxSize: null,
        uploadLimit: null,
      },
      webServer: null,
      database: { ...INFO.database, host: null, port: null },
    };
    expect(rowOf(info, 'info.server.web_server')).toMatchObject({ value: 'info.value.unset', muted: true });
    expect(rowOf(info, 'info.server.memory_limit')).toMatchObject({ value: 'info.value.unlimited', muted: true });
    expect(rowOf(info, 'info.server.max_execution_time')).toMatchObject({ value: 'info.value.unlimited' });
    expect(rowOf(info, 'info.database.server')).toMatchObject({ value: 'info.value.unset' });
    expect(informationSections(info, t, 'fr')[1].note).toBeNull();
  });

  it("écrit l'hôte de la base avec son port", () => {
    expect(rowOf(INFO, 'info.database.server')?.value).toBe('db:5432');
    expect(rowOf({ ...INFO, database: { ...INFO.database, port: null } }, 'info.database.server')?.value).toBe('db');
  });
  it('totalise les tables, les lignes et la taille de la base', () => {
    expect(rowOf(INFO, 'info.database.table_count')?.value).toBe('31');
    expect(rowOf(INFO, 'info.database.row_count')?.value).toBe((12480).toLocaleString('fr'));
    expect(rowOf(INFO, 'info.database.size')?.value).toMatch(/^3/);
  });
});

describe('filterExtensions', () => {
  it('filtre sans tenir compte de la casse', () => {
    expect(filterExtensions(INFO.php.extensions, ' ZEND ')).toEqual(['Zend OPcache']);
    expect(filterExtensions(INFO.php.extensions, '')).toEqual(INFO.php.extensions);
  });
});

describe('informationReport', () => {
  it('écrit chaque section, les extensions puis les commandes', () => {
    const report = informationReport(informationSections(INFO, t, 'fr'), INFO.php.extensions, INFO.commands, t);
    expect(report).toContain('## info.natheo.title\ninfo.report.line(info.natheo.version|2.1.0)');
    expect(report).toContain('info.report.line(info.server.web_server|nginx/1.27.3)');
    expect(report).toContain('## info.extensions.title\nCore, intl, pdo_mysql, Zend OPcache\n\n');
    expect(
      report
        .trimEnd()
        .endsWith(
          '## info.commands.title\n' +
            'info.report.line(natheo:action-log:purge|info.commands.usage_value(schedule))\n' +
            'info.report.line(messenger:consume async|info.commands.usage_value(worker))'
        )
    ).toBe(true);
  });
});

describe('createSystemInformation', () => {
  beforeEach(() => {
    vi.spyOn(toast, 'notify').mockImplementation(() => 0);
  });

  it('lit les informations puis copie le rapport', async () => {
    const copy = vi.fn().mockResolvedValue(undefined);
    const api = { get: vi.fn().mockResolvedValue(INFO) } as unknown as ApiClient;
    const screen = createSystemInformation({ api, t, locale: 'fr', copy });
    await screen.copyReport();
    expect(copy).not.toHaveBeenCalled();

    await screen.load();
    expect(api.get).toHaveBeenCalledWith('/admin/system_information');
    screen.term.value = 'pdo';
    expect(screen.extensions.value).toEqual(['pdo_mysql']);

    await screen.copyReport();
    expect(copy).toHaveBeenCalledWith(expect.stringContaining('## info.database.title'));
    expect(toast.notify).toHaveBeenCalledWith('success', 'info.screen.copied');
  });

  it('signale une copie refusée par le navigateur', async () => {
    const copy = vi.fn().mockRejectedValue(new DOMException('refus', 'NotAllowedError'));
    const api = { get: vi.fn().mockResolvedValue(INFO) } as unknown as ApiClient;
    const screen = createSystemInformation({ api, t, locale: 'fr', copy });
    await screen.load();
    await screen.copyReport();
    expect(toast.notify).toHaveBeenCalledWith('danger', 'info.screen.copy_failed');
  });

  it("signale une erreur de l'API", async () => {
    const api = { get: vi.fn().mockRejectedValue(new ApiError(500, 'Erreur')) } as unknown as ApiClient;
    const screen = createSystemInformation({ api, t, locale: 'fr' });
    await screen.load();
    expect(screen.information.value).toBeNull();
    expect(toast.notify).toHaveBeenCalledWith('danger', expect.any(String), undefined);
  });
});
