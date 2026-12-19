<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Repère d'un résultat de recherche : image, initiales d'un utilisateur sans avatar ou icône du module
 */
import { computed } from 'vue';
import { UiIcon } from '@ui';
import type { AdminSearchResult } from '@/ts/Admin/Api/AdminSearchResult.type';

const props = defineProps<{ result: AdminSearchResult; icon?: string }>();

const initials = computed(() =>
  props.result.title
    .split(/[\s._-]+/)
    .filter(Boolean)
    .map((word) => word[0])
    .join('')
    .slice(0, 2)
    .toUpperCase()
);
</script>

<template>
  <span v-if="result.image" class="block size-10 shrink-0 overflow-hidden rounded-[9px] bg-surface">
    <img :src="result.image" alt="" class="size-full object-cover" loading="lazy" />
  </span>
  <span
    v-else-if="result.type === 'user'"
    class="grid size-10 shrink-0 place-items-center rounded-full bg-primary-soft text-sm font-bold text-on-primary-soft"
    aria-hidden="true"
    >{{ initials }}</span
  >
  <span
    v-else
    class="grid size-10 shrink-0 place-items-center rounded-[9px] bg-surface text-fg-muted"
    aria-hidden="true"
  >
    <UiIcon v-if="icon" :path="icon" class="size-[18px]" />
    <UiIcon v-else name="search" class="size-[18px]" />
  </span>
</template>
