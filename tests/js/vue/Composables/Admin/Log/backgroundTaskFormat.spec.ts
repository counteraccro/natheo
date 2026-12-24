import { describe, expect, it } from 'vitest';
import {
  taskDuration,
  taskSourceLabel,
  taskStatus,
  taskTypeLabel,
} from '@/vue/Composables/Admin/Log/backgroundTaskFormat';

/** Traducteur de test : la clé suivie de ses paramètres */
const t = (key: string, params?: Record<string, string | number>): string =>
  params ? `${key}(${Object.values(params).join('|')})` : key;

describe('backgroundTaskFormat', () => {
  it('nomme le type et l’état, une valeur inconnue gardée telle quelle', () => {
    expect(taskTypeLabel('email', t)).toBe('log.task_type.email');
    expect(taskTypeLabel('projet', t)).toBe('projet');
    expect(taskStatus('failed', t)).toEqual({ label: 'log.task_status.failed', tone: 'danger' });
    expect(taskStatus('projet', t)).toEqual({ label: 'projet', tone: 'neutral' });
  });

  it('donne l’origine et la durée, absentes tant que la tâche n’a pas tourné', () => {
    expect(taskSourceLabel('visit', t)).toBe('log.task_source.visit');
    expect(taskSourceLabel(null, t)).toBe('–');
    expect(taskDuration(null, t)).toBe('log.tasks.duration_none');
    expect(taskDuration(0, t)).toBe('log.tasks.duration_short');
    expect(taskDuration(75, t)).toBe('log.tasks.duration_value(1|15)');
  });
});
