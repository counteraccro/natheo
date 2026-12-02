/**
 * Formulaire avec une section wide et un composant envoyé, partagé par les tests de rendu des thèmes
 */
import { vi } from 'vitest';
import { defineComponent, h, type PropType } from 'vue';
import { createAdminResource } from '@/vue/Composables/Admin/useAdminResource';
import { createFormScreen } from '@/vue/Composables/Admin/Screen/useFormScreen';
import { defineFormScreen } from '@/vue/Composables/Admin/Screen/defineScreen';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminCan } from '@/vue/Composables/Admin/useCan';
import type { FormPlacement } from '@/ts/Admin/Screen/FormScreen.type';

export type WideItem = {
  id: number;
  color: string;
  disabled: boolean;
  permissions: { edit: boolean; disable: boolean; delete: boolean };
};

/** Composant du module : affiche sa place et sa couleur, en change au clic */
export const WideField = defineComponent({
  props: { placement: String as PropType<FormPlacement>, color: String, data: Object, screen: Object },
  emits: ['update:color'],
  setup(props, { emit }) {
    return () =>
      h(
        'button',
        {
          type: 'button',
          class: 'wide-field',
          'data-placement': props.placement ?? 'none',
          onClick: () => emit('update:color', '#445566'),
        },
        props.color
      );
  },
});

/**
 * Écran d'édition chargé, section ordinaire puis section wide
 * @param t
 * @param leaveKey
 */
export async function wideScreen(t: (key: string) => string, leaveKey: string) {
  const getResource = vi.fn().mockResolvedValue({
    data: { id: 4, color: '#112233', disabled: false, permissions: { edit: true, disable: true, delete: true } },
    etag: '"v1"',
  });
  const patchResource = vi.fn().mockResolvedValue({
    data: { id: 4, color: '#445566', disabled: false, permissions: { edit: true, disable: true, delete: true } },
    etag: '"v2"',
  });
  const resource = createAdminResource<WideItem>(
    { getResource, patchResource } as unknown as ApiClient,
    t,
    '/admin/menus',
    4,
    { leaveKey }
  );
  const can: AdminCan = { canOperation: () => true, can: () => true, hasRole: () => false };
  const descriptor = defineFormScreen<WideItem>({
    resource: '/admin/menus',
    read: { operation: 'admin_menu_get' },
    title: { create: 'a', edit: 'b', view: 'c' },
    back: 'tag_index',
    leaveKey,
    initial: () => ({}),
    sections: [
      {
        title: 'menu.form.section_tree',
        kind: 'structure',
        wide: true,
        fields: [{ type: 'component', name: 'tree', component: WideField, submit: true, names: ['color'] }],
      },
      {
        title: 'menu.form.section_status',
        fields: [{ type: 'switch', name: 'disabled', label: 'menu.form.disabled' }],
      },
    ],
    update: { operation: 'admin_menu_patch' },
    messages: { saved: 'menu.notify.saved' },
    rowLabel: (item) => String(item.id),
  });
  const screen = createFormScreen(descriptor, {
    t,
    can,
    confirm: vi.fn(),
    router: { push: vi.fn(), replace: vi.fn() },
    resource,
    locales: ['fr'],
    currentLocale: 'fr',
  });
  await resource.load();
  return { screen, resource, patchResource };
}
