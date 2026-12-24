import { describe, expect, it, vi } from 'vitest';
import { computed, ref } from 'vue';
import { mount } from '@vue/test-utils';
import SystemOptionConflict from '@admin/Modules/SystemOption/SystemOptionConflict.vue';
import SystemOptionConsentReset from '@admin/Modules/SystemOption/SystemOptionConsentReset.vue';
import SystemOptionList from '@admin/Modules/SystemOption/SystemOptionList.vue';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { UI_LABELS } from '@/vue/Composables/Admin/Ui/useUiLabels';
import { useFormErrors } from '@/vue/Composables/Admin/Ui/useFormErrors';
import { bootstrap } from '@tests/vue/Composables/Admin/support';
import { labels } from '@tests/vue/Components/Admin/Ui/support';
import type { SystemOptions } from '@/vue/Composables/Admin/Option/useSystemOptions';
import type { AdminOption } from '@/ts/Admin/Api/AdminOption.type';

const t = (key: string, params: Record<string, unknown> = {}): string =>
  Object.keys(params).length ? `${key} ${JSON.stringify(params)}` : key;

const global = {
  provide: { [ADMIN_CONTEXT as symbol]: { ...createAdminContext(bootstrap()), t }, [UI_LABELS as symbol]: labels },
};

const optionOf = (id: string, values: Partial<AdminOption> = {}): AdminOption => ({
  id,
  type: 'text',
  label: id,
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

describe('SystemOptionConflict', () => {
  it.each([
    [optionOf('site_name', { value: 'Autre' }), 'option_system.conflict.message {"value":"Autre"}'],
    [optionOf('site_name', { value: '' }), 'option_system.conflict.message_empty'],
    [optionOf('site_open', { type: 'boolean', value: true }), 'option_system.conflict.message_boolean {"state":"on"}'],
    [
      optionOf('site_theme', { type: 'choice', value: 'b', choices: [{ value: 'b', label: 'Thème B' }] }),
      'option_system.conflict.message {"value":"Thème B"}',
    ],
    [
      optionOf('footer_text', { value: null, translations: [{ locale: 'fr', value: 'Pied' }] }),
      'option_system.conflict.message {"value":"Pied"}',
    ],
  ])('décrit la valeur enregistrée par l’autre compte (%#)', (option, message) => {
    expect(mount(SystemOptionConflict, { props: { option }, global }).text()).toContain(message);
  });

  it('garde sa valeur ou reprend celle enregistrée', async () => {
    const wrapper = mount(SystemOptionConflict, { props: { option: optionOf('site_name') }, global });
    const [keep, take] = wrapper.findAll('button');
    await keep.trigger('click');
    await take.trigger('click');
    expect(Object.keys(wrapper.emitted())).toEqual(expect.arrayContaining(['keep', 'take']));
  });
});

describe('SystemOptionConsentReset', () => {
  it('donne la date de la dernière demande et redemande au clic', async () => {
    const wrapper = mount(SystemOptionConsentReset, {
      props: { option: optionOf('consent_reset_at', { value: '2026-12-11T10:00:00+00:00' }) },
      global,
    });
    expect(wrapper.text()).toContain('option_system.consent_reset.last');
    await wrapper.get('button').trigger('click');
    expect(wrapper.emitted('reset')).toHaveLength(1);
  });

  it('signale une demande jamais faite', () => {
    const wrapper = mount(SystemOptionConsentReset, { props: { option: optionOf('consent_reset_at') }, global });
    expect(wrapper.text()).toContain('option_system.consent_reset.never');
  });
});

describe('SystemOptionList', () => {
  const stateWith = (options: AdminOption[], conflict: AdminOption | null = null) =>
    ({
      options: computed(() => options),
      draft: ref({ site_name: 'Saisie' }),
      errors: useFormErrors(),
      saving: ref(false),
      saved: ref(null),
      conflict: ref(conflict),
      isImmediate: (option: AdminOption) => option.type === 'boolean',
      update: vi.fn(),
      save: vi.fn(),
      resetConsent: vi.fn(),
      keepMine: vi.fn(),
      takeTheirs: vi.fn(),
    }) as unknown as SystemOptions;

  it('affiche la saisie, le bouton de consentement et le conflit sous son champ', async () => {
    const site = optionOf('site_name', { value: 'Nathéo' });
    const state = stateWith([site, optionOf('consent_reset_at')], { ...site, value: 'Autre' });
    const wrapper = mount(SystemOptionList, { props: { state }, global });

    expect((wrapper.get('input').element as HTMLInputElement).value).toBe('Saisie');
    expect(wrapper.text()).toContain('option_system.consent_reset.button');
    expect(wrapper.text()).toContain('option_system.conflict.message {"value":"Autre"}');

    await wrapper.get('input').setValue('Nouveau');
    expect(state.update).toHaveBeenCalledWith(site, 'Nouveau');
    await wrapper.get('form').trigger('submit');
    expect(state.save).toHaveBeenCalled();
  });
});
