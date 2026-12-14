import { describe, expect, it } from 'vitest';
import { createMemoryHistory, createRouter } from 'vue-router';
import { levelGroupOf } from '@/vue/Composables/Admin/Log/logFormat';
import {
  actionLabel,
  actionTone,
  changeLabel,
  changeLabelsOf,
  moduleLabel,
} from '@/vue/Composables/Admin/Log/actionLogFormat';
import { defineFormScreen } from '@/vue/Composables/Admin/Screen/defineScreen';
import { moduleOf } from '../support';

const translate = (key: string) => key.toUpperCase();

const tagForm = defineFormScreen({
  resource: '/admin/tags',
  title: { create: 'tag.form.title_create', edit: 'tag.form.title_edit', view: 'tag.form.title_edit' },
  back: 'tag_index',
  leaveKey: 'tag',
  rowLabel: () => '',
  initial: () => ({}),
  sections: [
    {
      title: 'tag.form.section',
      fields: [
        { type: 'text', name: 'color', label: 'tag.form.color' },
        { type: 'translations', name: 'translations', field: 'label', label: 'tag.form.label' },
      ],
    },
  ],
  update: { operation: 'admin_tag_patch' },
  read: { operation: 'admin_tag_get' },
  messages: { saved: 'tag.notify.saved' },
});

function router() {
  const component = { template: '<div />' };
  return createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/tags', name: 'tag_index', component, meta: { module: 'tag' } },
      { path: '/tags/:id', name: 'tag_edit', component, meta: { module: 'tag', domains: ['tag'], form: tagForm } },
      { path: '/faqs/:id', name: 'faq_edit', component, meta: { module: 'faq', form: tagForm } },
      {
        path: '/media',
        name: 'media',
        component,
        meta: {
          module: 'media',
          changes: { 'translations.alt': 'media.detail.alt', folderPath: 'media.detail.folder' },
        },
      },
    ],
  });
}

describe('libellés des logs', () => {
  it('range chaque niveau dans son groupe, débogage sans niveau', () => {
    expect(levelGroupOf('critical').value).toBe('error');
    expect(levelGroupOf('notice').value).toBe('info');
    expect(levelGroupOf(null).value).toBe('debug');
  });

  it('nomme et colore les actions connues, garde le nom d’une action inconnue', () => {
    expect(actionLabel('delete', translate)).toBe('LOG.ACTION.DELETE');
    expect(actionTone('delete')).toBe('danger');
    expect(actionLabel('export', translate)).toBe('export');
    expect(actionTone('export')).toBe('neutral');
  });

  it('nomme un module visible, garde l’identifiant d’un module absent', () => {
    expect(moduleLabel([{ ...moduleOf('tag'), label: 'Tags' }], 'tag')).toBe('Tags');
    expect(moduleLabel([], 'tag')).toBe('tag');
  });

  it('lit les libellés des champs dans les formulaires du module', () => {
    const labels = changeLabelsOf(router(), 'tag');
    expect(labels.domains).toEqual(['tag']);
    expect([...labels.fields]).toEqual([
      ['color', 'tag.form.color'],
      ['translations.label', 'tag.form.label'],
    ]);
  });

  it('nomme un champ modifié, avec sa langue pour une traduction', () => {
    const labels = changeLabelsOf(router(), 'tag');
    expect(changeLabel('color', labels, translate, 'fr')).toBe('TAG.FORM.COLOR');
    expect(changeLabel('translations.en.label', labels, translate, 'fr')).toBe('TAG.FORM.LABEL (Anglais)');
    expect(changeLabel('blocks', labels, translate, 'fr')).toBe('blocks');
  });

  it('reprend les libellés déclarés par un module sans formulaire, la langue placée par le libellé', () => {
    const labels = changeLabelsOf(router(), 'media');
    expect(changeLabel('folderPath', labels, translate, 'fr')).toBe('MEDIA.DETAIL.FOLDER');
    expect(changeLabel('translations.fr.alt', labels, translate, 'fr')).toBe('MEDIA.DETAIL.ALT (Français)');

    const withLanguage = (_key: string, params?: Record<string, unknown>) => `Texte (${String(params?.language)})`;
    expect(changeLabel('translations.en.alt', labels, withLanguage, 'fr')).toBe('Texte (Anglais)');
  });
});
