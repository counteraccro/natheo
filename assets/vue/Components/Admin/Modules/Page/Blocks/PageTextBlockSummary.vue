<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Résumé d'un bloc texte dans le plan de la page : premier titre et début du texte de la langue affichée
 */
import { computed } from 'vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { REFERENCE_LINE } from '@/vue/Composables/Admin/Editor/NatheoEditor/carouselPattern';
import { usePageEditor } from '@/vue/Composables/Admin/Page/usePageEditor';
import type { AdminPageBlock, AdminPageTextBlock } from '@/ts/Admin/Api/AdminPage.type';

const props = defineProps<{ block: AdminPageBlock }>();

const { t } = useAdminContext();
const { localeIndex } = usePageEditor();

/** Ligne sans sa mise en forme, un carrousel cité remplacé par son type */
const plainText = (line: string): string =>
  REFERENCE_LINE.test(line)
    ? `(${t('page.block.type_carousel')})`
    : line.replace(/!?\[([^\]]*)\]\([^)]*\)/g, '$1').replace(/[*_`#>|]/g, '');

const excerpt = computed(() => {
  const markdown = (props.block.content as AdminPageTextBlock).translations[localeIndex.value]?.text ?? '';
  const lines = markdown.split('\n').filter((line) => line.trim() !== '');
  const heading = lines.find((line) => /^#{1,6}\s/.test(line));
  const body = lines
    .filter((line) => line !== heading)
    .map(plainText)
    .join(' ')
    .trim();
  return { heading: heading?.replace(/^#+\s*/, '') ?? '', body: body.slice(0, 220) };
});
</script>

<template>
  <span v-if="excerpt.heading || excerpt.body" class="line-clamp-4 text-sm text-fg-muted">
    <b v-if="excerpt.heading" class="block font-[650] text-fg">{{ excerpt.heading }}</b>
    {{ excerpt.body }}
  </span>
  <span v-else class="text-sm text-fg-subtle italic">{{ t('page.block.text_empty') }}</span>
</template>
