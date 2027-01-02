import { describe, expect, it } from 'vitest';
import { defineComponent } from 'vue';
import { mountFront } from '@tests/vue/Components/Front/support';
import { useEditModeUrl, usePageEditing } from '@/vue/Composables/Front/Edit/usePageEditing';
import type { FrontUser } from '@/ts/Front/FrontProps.type';

function editModeOf(editUrl: string | null) {
  let result: { url: string | null; editing: unknown } | null = null;
  const Probe = defineComponent({
    setup() {
      result = { url: useEditModeUrl().value, editing: usePageEditing().value };
      return () => null;
    },
  });
  mountFront(Probe, {}, { user: { login: 'admin', avatar: null, canModerate: true, editUrl } as FrontUser });
  return result as unknown as { url: string | null; editing: unknown };
}

describe('usePageEditing', () => {
  it('ouvre la page affichée en édition pour qui peut la modifier', () => {
    expect(editModeOf('/admin/fr/pages/4')).toEqual({ url: `${window.location.pathname}?edit=1`, editing: null });
    expect(editModeOf(null).url).toBeNull();
  });
});
