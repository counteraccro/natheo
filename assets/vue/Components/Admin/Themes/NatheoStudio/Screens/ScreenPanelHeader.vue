<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * En-tête d'un panneau d'écran Natheo-Studio : icône du type de section, titre et sous-titre traduits
 */
import { UiIcon } from '@ui';
import { SECTION_ICONS, type SectionKind } from '@/vue/Composables/Admin/Screen/sectionKinds';

defineProps<{ title: string; description?: string; kind?: SectionKind }>();
</script>

<template>
  <header class="flex items-center gap-3 border-b border-line px-5 py-4">
    <span
      v-if="kind"
      class="grid size-8 shrink-0 place-items-center rounded-sm bg-surface text-fg-muted"
      aria-hidden="true"
    >
      <UiIcon :name="SECTION_ICONS[kind]" class="size-[18px]" />
    </span>
    <div class="min-w-0">
      <h2 class="m-0 text-md font-[650]">{{ title }}</h2>
      <p v-if="description" class="m-0 mt-0.5 text-sm text-fg-subtle">{{ description }}</p>
    </div>
  </header>
</template>
