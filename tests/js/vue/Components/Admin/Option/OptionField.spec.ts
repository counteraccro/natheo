import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import OptionField from '@admin/Option/OptionField.vue';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { UI_LABELS } from '@/vue/Composables/Admin/Ui/useUiLabels';
import { bootstrap } from '@tests/vue/Composables/Admin/support';
import { labels } from '@tests/vue/Components/Admin/Ui/support';
import type { AdminOption, AdminOptionValue } from '@/ts/Admin/Api/AdminOption.type';

const t = (key: string, params: Record<string, unknown> = {}): string =>
  Object.keys(params).length ? `${key} ${JSON.stringify(params)}` : key;

const optionOf = (values: Partial<AdminOption> = {}): AdminOption => ({
  id: 'site_name',
  type: 'text',
  label: 'Nom du site',
  help: null,
  placeholder: null,
  required: false,
  value: '',
  translations: [],
  emptyFallback: false,
  choices: [],
  category: { id: 'site', title: 'Site', description: '', icon: 'globe', position: 10 },
  permissions: { edit: true, disable: false, delete: false },
  ...values,
});

/** Option traduisible fr (par défaut), en, es */
const translatable = (texts: Record<string, string>, values: Partial<AdminOption> = {}): AdminOption =>
  optionOf({
    id: 'consent_text',
    type: 'textarea',
    value: null,
    translations: ['fr', 'en', 'es'].map((locale) => ({ locale, value: texts[locale] ?? '' })),
    ...values,
  });

function mountField(option: AdminOption, modelValue: AdminOptionValue, props: Record<string, unknown> = {}) {
  const context = { ...createAdminContext(bootstrap()), t };
  return mount(OptionField, {
    props: { option, modelValue, ...props },
    global: { provide: { [ADMIN_CONTEXT as symbol]: context, [UI_LABELS as symbol]: labels } },
  });
}

async function hintOn(texts: Record<string, string>, locale: string, values: Partial<AdminOption> = {}) {
  const wrapper = mountField(translatable(texts, values), texts);
  await wrapper.findAll('[role="tab"]')[['fr', 'en', 'es'].indexOf(locale)].trigger('click');
  return wrapper.text();
}

describe('OptionField', () => {
  it('émet un booléen pour un interrupteur', async () => {
    const wrapper = mountField(optionOf({ type: 'boolean', value: false }), false);
    await wrapper.get('[role="switch"]').trigger('click');
    expect(wrapper.emitted('update:modelValue')).toEqual([[true]]);
  });

  it('émet la valeur choisie dans une liste', async () => {
    const option = optionOf({
      type: 'choice',
      value: 'a',
      choices: [
        { value: 'a', label: 'A' },
        { value: 'b', label: 'B' },
      ],
    });
    const wrapper = mountField(option, 'a');
    await wrapper.get('select').setValue('b');
    expect(wrapper.emitted('update:modelValue')).toContainEqual(['b']);
  });

  it('verrouille une option en lecture seule', () => {
    const wrapper = mountField(optionOf({ permissions: { edit: false, disable: false, delete: false } }), '/media');
    expect(wrapper.get('input').attributes('readonly')).toBeDefined();
  });

  it('émet les textes par langue en gardant les autres', async () => {
    const wrapper = mountField(translatable({ fr: 'Bonjour' }), { fr: 'Bonjour' });
    await wrapper.get('textarea').setValue('Salut');
    expect(wrapper.emitted('update:modelValue')).toContainEqual([{ fr: 'Salut' }]);
  });

  it('annonce le texte de la langue par défaut sous une langue vide', async () => {
    expect(await hintOn({ fr: 'Accepter' }, 'en', { emptyFallback: true })).toContain('admin_app.option.empty_default');
  });

  it('annonce la première langue remplie quand la langue par défaut est vide', async () => {
    const text = await hintOn({ en: 'Hello' }, 'fr');
    expect(text).toContain('admin_app.option.empty_default');
    expect(text).not.toContain('admin_app.option.empty_none');
  });

  it('annonce le libellé du thème quand toutes les langues sont vides', async () => {
    expect(await hintOn({}, 'fr', { emptyFallback: true })).toContain('admin_app.option.empty_theme');
    expect(await hintOn({}, 'fr')).toContain('admin_app.option.empty_none');
  });

  it('n’annonce rien sous une langue remplie', async () => {
    expect(await hintOn({ fr: 'Texte' }, 'fr')).not.toContain('admin_app.option.empty');
  });
});
