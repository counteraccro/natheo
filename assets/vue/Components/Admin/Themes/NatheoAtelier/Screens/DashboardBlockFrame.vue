<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Cadre Natheo-Atelier d'un bloc du tableau de bord : colonne de l'établi avec titre, nombre et lien vers la liste,
 * bandeau pour un bloc sans en-tête, fond teinté pour un bloc qui demande une action
 */
import { computed, useId } from 'vue';
import { RouterLink } from 'vue-router';
import type { DashboardBlockFrameProps } from '@/ts/Admin/Dashboard/DashboardBlock.type';

const props = defineProps<DashboardBlockFrameProps>();
defineSlots<{ default?: () => unknown; aside?: () => unknown }>();

const titleId = `dashboard-block-${useId()}`;
const TONES = { warning: 'bg-warning-soft', success: 'bg-success-soft' };
const background = computed(() =>
  props.tone
    ? `${TONES[props.tone]} [--dashboard-row-hover:var(--bg)] [--dashboard-row-radius:8px] [--dashboard-row-x:10px]`
    : props.bare
      ? 'bg-bg ring-1 ring-line'
      : 'bg-bench [--dashboard-row-hover:var(--bench-hover)] [--dashboard-row-radius:8px] [--dashboard-row-x:10px]'
);
</script>

<template>
  <section v-if="bare" class="h-full rounded-xl" :class="background" :aria-label="title">
    <slot />
  </section>
  <section v-else class="h-full rounded-xl px-1.5 pt-1 pb-1.5" :class="background" :aria-labelledby="titleId">
    <header class="flex items-center gap-2 px-2.5 pt-2.5 pb-2">
      <h2 :id="titleId" class="m-0 min-w-0 text-[14px] font-[650]">
        {{ title }}
        <span v-if="count !== undefined" class="ml-1 font-medium text-fg-subtle tabular-nums">{{ count }}</span>
      </h2>
      <div v-if="$slots.aside" class="ml-auto">
        <slot name="aside" />
      </div>
      <RouterLink
        v-else-if="more"
        :to="more.to"
        class="ui-ring ml-auto rounded-xs text-[12.5px] font-semibold whitespace-nowrap text-primary no-underline hover:underline"
      >
        {{ more.label }}
      </RouterLink>
    </header>
    <slot />
  </section>
</template>
