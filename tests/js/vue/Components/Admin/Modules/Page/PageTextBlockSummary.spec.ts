import { describe, expect, it } from 'vitest';
import { ref } from 'vue';
import { mount } from '@vue/test-utils';
import PageTextBlockSummary from '@admin/Modules/Page/Blocks/PageTextBlockSummary.vue';
import { ADMIN_CONTEXT } from '@/vue/Composables/Admin/useAdminContext';
import { PAGE_EDITOR } from '@/vue/Composables/Admin/Page/usePageEditor';
import type { AdminPageBlock } from '@/ts/Admin/Api/AdminPage.type';

const summary = (text: string): string => {
  const block = { id: 1, slot: 1, type: 'text', content: { translations: [{ locale: 'fr', text }] } };
  return mount(PageTextBlockSummary, {
    props: { block: block as AdminPageBlock },
    global: {
      provide: {
        [ADMIN_CONTEXT as symbol]: { t: (key: string) => key },
        [PAGE_EDITOR as symbol]: { localeIndex: ref(0) },
      },
    },
  }).text();
};

describe('PageTextBlockSummary', () => {
  it('montre le premier titre et le début du texte sans mise en forme', () => {
    expect(summary('## Titre\n\nUn **mot** et un [lien](/x)')).toMatch(/^Titre\s*Un mot et un lien$/);
    expect(summary('')).toBe('page.block.text_empty');
  });

  it('nomme un carrousel cité à la place de sa référence', () => {
    expect(summary('Avant\n\n[[carousel:3]]\n\n> [[carousel:30]]')).toBe(
      'Avant (page.block.type_carousel) (page.block.type_carousel)'
    );
  });
});
