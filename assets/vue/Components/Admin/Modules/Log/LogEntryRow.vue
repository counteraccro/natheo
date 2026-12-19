<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ligne d'un fichier de log : heure, niveau, message et, à la demande, contexte et données ajoutées
 */
import { computed, ref, useId } from 'vue';
import { UiBadge, UiHighlight, UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { LOG_LEVELS, levelGroupOf } from '@/vue/Composables/Admin/Log/logFormat';
import type { AdminLogEntry } from '@/ts/Admin/Api/AdminLog.type';

/** dated : fichier d'un seul jour, heure seule ; showChannel : canal de la ligne affiché */
const props = defineProps<{ entry: AdminLogEntry; term: string; dated: boolean; showChannel: boolean }>();

const { t, bootstrap } = useAdminContext();
const open = ref(false);
const detailsId = useId();
const group = computed(() => levelGroupOf(props.entry.level));
const date = computed(() => (props.entry.datetime ? new Date(props.entry.datetime) : null));
const time = computed(() =>
  date.value === null
    ? ''
    : new Intl.DateTimeFormat(
        bootstrap.locale,
        props.dated
          ? { hour: '2-digit', minute: '2-digit', second: '2-digit' }
          : { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit' }
      ).format(date.value)
);
const fullDate = computed(() =>
  date.value === null
    ? undefined
    : new Intl.DateTimeFormat(bootstrap.locale, { dateStyle: 'medium', timeStyle: 'medium' }).format(date.value)
);
const hasDetails = computed(() => props.entry.context !== null || props.entry.extra !== null);
</script>

<template>
  <li
    class="grid grid-cols-[74px_92px_minmax(0,1fr)] items-start gap-x-3.5 gap-y-1 border-b border-line px-5 py-2.5 last:border-b-0 max-[860px]:grid-cols-1"
    :class="{
      'shadow-[inset_3px_0_0_var(--danger)]': group.tone === 'danger',
      'shadow-[inset_3px_0_0_var(--warning)]': group.tone === 'warning',
    }"
  >
    <time
      :datetime="entry.datetime ?? undefined"
      :title="fullDate"
      class="font-mono text-xs leading-5 text-fg-subtle tabular-nums"
      >{{ time }}</time
    >
    <span>
      <UiBadge
        v-if="entry.level"
        :tone="group.tone"
        :dot="false"
        class="min-w-[92px] justify-center text-[10.5px] tracking-[0.02em] uppercase"
        >{{ t(LOG_LEVELS[entry.level]) }}</UiBadge
      >
    </span>
    <div class="min-w-0">
      <p class="m-0 leading-5 [overflow-wrap:anywhere] whitespace-pre-wrap">
        <UiHighlight :text="entry.message" :term="term" />
        <UiBadge v-if="showChannel && entry.channel" :dot="false" class="ml-1.5">{{ entry.channel }}</UiBadge>
      </p>
      <button
        v-if="hasDetails"
        type="button"
        class="ui-ring mt-1 inline-flex items-center gap-1 rounded-sm border-0 bg-transparent p-0 text-[12.5px] font-semibold text-primary"
        :aria-expanded="open"
        :aria-controls="detailsId"
        @click="open = !open"
      >
        {{ t('log.viewer.details') }}
        <UiIcon name="chevron-down" class="size-3.5 transition-transform" :class="{ 'rotate-180': open }" />
      </button>
      <div v-if="hasDetails && open" :id="detailsId" class="mt-1.5 grid gap-1.5">
        <template
          v-for="block in [
            { label: t('log.viewer.context'), value: entry.context },
            { label: t('log.viewer.extra'), value: entry.extra },
          ]"
          :key="block.label"
        >
          <section v-if="block.value">
            <h3 class="m-0 mb-1 text-xs font-semibold text-fg-subtle">{{ block.label }}</h3>
            <pre
              class="m-0 max-h-[280px] overflow-auto rounded-lg bg-code px-3 py-2.5 font-mono text-xs leading-normal [overflow-wrap:anywhere] whitespace-pre-wrap text-on-code"
            ><UiHighlight :text="block.value" :term="term" /></pre>
          </section>
        </template>
      </div>
    </div>
  </li>
</template>
