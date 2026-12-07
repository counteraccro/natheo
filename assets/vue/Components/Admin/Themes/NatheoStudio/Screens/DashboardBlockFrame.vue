<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Cadre Natheo-Studio d'un bloc du tableau de bord : panneau avec icône, titre, nombre et lien vers la liste ; un bloc
 * teinté garde le panneau, son contenu porte l'état
 */
import { useId } from 'vue';
import { RouterLink } from 'vue-router';
import { UiIcon } from '@ui';
import type { DashboardBlockFrameProps } from '@/ts/Admin/Dashboard/DashboardBlock.type';

defineProps<DashboardBlockFrameProps>();
defineSlots<{ default?: () => unknown; aside?: () => unknown }>();

const titleId = `dashboard-block-${useId()}`;
</script>

<template>
  <section v-if="bare" class="h-full rounded-lg border border-line bg-bg shadow-panel" :aria-label="title">
    <slot />
  </section>
  <section v-else class="h-full rounded-lg border border-line bg-bg shadow-panel" :aria-labelledby="titleId">
    <header class="flex items-center gap-3 border-b border-line px-5 py-4">
      <span
        v-if="icon"
        class="grid size-8 shrink-0 place-items-center rounded-sm bg-surface text-fg-muted"
        aria-hidden="true"
      >
        <UiIcon :name="icon" class="size-[18px]" />
      </span>
      <h2 :id="titleId" class="m-0 min-w-0 text-md font-[650]">
        {{ title }}
        <span v-if="count !== undefined" class="ml-1 font-medium text-fg-subtle tabular-nums">{{ count }}</span>
      </h2>
      <div v-if="$slots.aside" class="ml-auto">
        <slot name="aside" />
      </div>
      <RouterLink
        v-else-if="more"
        :to="more.to"
        class="ui-ring ml-auto rounded-xs text-sm font-semibold whitespace-nowrap text-primary no-underline hover:underline"
      >
        {{ more.label }}
      </RouterLink>
    </header>
    <slot />
  </section>
</template>
