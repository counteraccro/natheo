<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Vue d'un carrousel dans Natheo-Editor, carte sélectionnable et déplaçable ; sa référence hors du back-office
 */
import { inject } from 'vue';
import { NodeViewWrapper, nodeViewProps } from '@tiptap/vue-3';
import CarouselReferenceSummary from '@admin/Editors/NatheoEditor/Modules/Carousel/CarouselReferenceSummary.vue';
import { ADMIN_CONTEXT } from '@/vue/Composables/Admin/useAdminContext';

defineProps(nodeViewProps);
const available = inject(ADMIN_CONTEXT, null) !== null;
</script>

<template>
  <NodeViewWrapper
    class="natheo-editor-carousel my-4 cursor-default rounded-lg border p-3 select-none"
    :class="
      selected ? 'border-primary bg-primary-soft outline-1 outline-primary' : 'border-line bg-bg hover:bg-surface'
    "
    contenteditable="false"
    data-drag-handle
  >
    <CarouselReferenceSummary v-if="available" :id="node.attrs.id" />
    <template v-else>[[carousel:{{ node.attrs.id }}]]</template>
  </NodeViewWrapper>
</template>
