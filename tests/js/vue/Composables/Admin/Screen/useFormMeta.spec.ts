import { describe, expect, it } from 'vitest';
import { defineComponent, h, ref, type ComputedRef } from 'vue';
import { mount } from '@vue/test-utils';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useFormMeta, type FormMetaItem } from '@/vue/Composables/Admin/Screen/useFormMeta';
import { bootstrap } from '@tests/vue/Composables/Admin/support';
import type { FormMeta, FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';
import type { ScreenItem } from '@/ts/Admin/Screen/Screen.type';

type Item = ScreenItem & { lastLoginAt: string | null; note: string };

function metaOf(meta: FormMeta<Item>[], data: Partial<Item>): FormMetaItem[] {
  const screen = {
    descriptor: { meta },
    resource: { data: ref({ id: 1, ...data }) },
  } as unknown as FormScreenState<Item>;
  let items!: ComputedRef<FormMetaItem[]>;
  mount(
    defineComponent({
      setup() {
        items = useFormMeta(screen);
        return () => h('div');
      },
    }),
    { global: { provide: { [ADMIN_CONTEXT as symbol]: createAdminContext(bootstrap()) } } }
  );
  return items.value;
}

describe('useFormMeta', () => {
  const lastLogin: FormMeta<Item> = {
    name: 'lastLoginAt',
    label: 'x',
    value: (item) => item.lastLoginAt,
    date: true,
    empty: 'user.editor.meta_never',
  };

  it('affiche le texte de empty à la place d une date vide, sans date au survol', () => {
    const [item] = metaOf([lastLogin], { lastLoginAt: null });
    expect(item.value).toBe('user.editor.meta_never');
    expect(item.title).toBeUndefined();
  });

  it('affiche la date relative et la date complète au survol quand elle existe', () => {
    const [item] = metaOf([lastLogin], { lastLoginAt: '2026-12-01T10:00:00+00:00' });
    expect(item.value).not.toBe('user.editor.meta_never');
    expect(item.title).toContain('2026');
  });

  it('affiche « — » pour une valeur vide sans empty', () => {
    const [date, text] = metaOf(
      [
        { name: 'lastLoginAt', label: 'x', value: (item) => item.lastLoginAt, date: true },
        { name: 'note', label: 'y', value: (item) => item.note },
      ],
      { lastLoginAt: null, note: '' }
    );
    expect(date.value).toBe('—');
    expect(text.value).toBe('—');
  });

  it('affiche « — » sans date au survol pour une date de modification vide', () => {
    const [item] = metaOf(['updatedAt'], { updatedAt: null } as Partial<Item>);
    expect(item.value).toBe('—');
    expect(item.title).toBeUndefined();
  });
});
