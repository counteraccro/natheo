<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Panneau d'une partie du compte : en-tête avec icône, titre et explication, contenu avec marge ou collé
 */
import { UiIcon } from '@ui';
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';

withDefaults(defineProps<{ title: string; description?: string; icon?: IconName; danger?: boolean }>(), {
  description: undefined,
  icon: undefined,
});
</script>

<template>
  <section
    class="rounded-lg border bg-bg shadow-panel"
    :class="danger ? 'border-[color-mix(in_srgb,var(--danger)_35%,var(--line))]' : 'border-line'"
  >
    <header class="flex items-center gap-3 border-b border-line px-5 py-4">
      <span
        v-if="icon"
        class="grid size-8 shrink-0 place-items-center rounded-sm"
        :class="danger ? 'bg-danger-soft text-danger' : 'bg-surface text-fg-muted'"
        aria-hidden="true"
      >
        <UiIcon :name="icon" class="size-[18px]" />
      </span>
      <div class="min-w-0">
        <h2 class="m-0 text-md font-[650]">{{ title }}</h2>
        <p v-if="description" class="m-0 mt-0.5 text-sm text-fg-subtle">{{ description }}</p>
      </div>
    </header>
    <div class="p-5">
      <slot />
    </div>
  </section>
</template>
