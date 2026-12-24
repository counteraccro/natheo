<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tags d'une page, colonne de la liste : pastille de leur couleur et libellé
 */
import { computed } from 'vue';
import type { AdminPageTag } from '@/ts/Admin/Api/AdminPage.type';

const props = defineProps<{ value: unknown }>();

const tags = computed(() => (Array.isArray(props.value) ? (props.value as AdminPageTag[]) : []));
</script>

<template>
  <span class="flex flex-wrap gap-1.5">
    <span
      v-for="tag in tags"
      :key="tag.id"
      class="inline-flex items-center gap-1 rounded-full border border-line px-2 py-0.5 text-xs text-fg-muted"
    >
      <span class="size-2 rounded-full" :style="{ backgroundColor: tag.color }" aria-hidden="true"></span>
      {{ tag.label }}
    </span>
  </span>
</template>
