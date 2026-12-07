<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Cadre Natheo-Atelier d'un bloc du tableau de bord : colonne de l'établi avec titre, nombre et lien vers la liste
 */
import { useId } from 'vue';
import { RouterLink } from 'vue-router';
import type { DashboardBlockFrameProps } from '@/ts/Admin/Dashboard/DashboardBlock.type';

defineProps<DashboardBlockFrameProps>();
defineSlots<{ default?: () => unknown }>();

const titleId = `dashboard-block-${useId()}`;
</script>

<template>
  <section
    class="h-full rounded-xl bg-bench px-1.5 pt-1 pb-1.5 [--dashboard-row-hover:var(--bench-hover)]"
    :aria-labelledby="titleId"
  >
    <header class="flex items-center gap-2 px-2.5 pt-2.5 pb-2">
      <h2 :id="titleId" class="m-0 min-w-0 text-[14px] font-[650]">
        {{ title }}
        <span v-if="count !== undefined" class="ml-1 font-medium text-fg-subtle tabular-nums">{{ count }}</span>
      </h2>
      <RouterLink
        v-if="more"
        :to="more.to"
        class="ui-ring ml-auto rounded-xs text-[12.5px] font-semibold whitespace-nowrap text-primary no-underline hover:underline"
      >
        {{ more.label }}
      </RouterLink>
    </header>
    <slot />
  </section>
</template>
