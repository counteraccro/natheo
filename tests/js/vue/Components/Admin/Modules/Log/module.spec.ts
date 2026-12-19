import { describe, expect, it } from 'vitest';
import logModule from '@admin/Modules/Log/module';

const catalogues = import.meta.glob<string>('/translations/log+intl-icu.*.yaml', {
  eager: true,
  query: '?raw',
  import: 'default',
});

const sources = import.meta.glob<string>(
  [
    '/assets/vue/Components/Admin/Modules/Log/*',
    '/assets/vue/Composables/Admin/Log/*',
    '/assets/vue/Components/Admin/Themes/NatheoAtelier/Pages/LogFilesScreen.vue',
  ],
  { eager: true, query: '?raw', import: 'default' }
);

/** Clés du catalogue, une par ligne « clé: valeur » */
const catalogue = (locale: string): Set<string> =>
  new Set(catalogues[`/translations/log+intl-icu.${locale}.yaml`].split('\n').map((line) => line.split(':')[0]));

/** Clés log.* écrites dans les composants et composables du module */
const usedKeys = (): string[] =>
  [...new Set(Object.values(sources).flatMap((source) => source.match(/'log\.[a-z0-9_.]+'/g) ?? []))].map((key) =>
    key.slice(1, -1)
  );

describe('module Logs', () => {
  it('déclare les fichiers, le journal, les tâches et leur consultation', () => {
    expect(logModule.id).toBe('log');
    expect(logModule.domains).toEqual(['log']);
    expect(logModule.routes.map((route) => [route.name, route.path])).toEqual([
      ['log_index', '/logs'],
      ['log_actions', '/logs/actions'],
      ['log_action_view', '/logs/actions/:id(\\d+)'],
      ['log_tasks', '/logs/tasks'],
      ['log_task_view', '/logs/tasks/:id(\\d+)'],
    ]);
  });

  it.each(['fr', 'en', 'es'])('traduit chaque clé du module en %s', (locale) => {
    const messages = catalogue(locale);
    expect(usedKeys().length).toBeGreaterThan(50);
    expect(usedKeys().filter((key) => !messages.has(key))).toEqual([]);
  });
});
