<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fichiers de log groupés par jour, chacun ouvert dans la lecture par l'adresse (?file=)
 */
import { RouterLink, useRoute } from 'vue-router';
import { UiBadge, UiSkeleton } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { dayOf, type LogFiles } from '@/vue/Composables/Admin/Log/useLogFiles';
import { LOG_CHANNELS } from '@/vue/Composables/Admin/Log/logFormat';
import { formatSize } from '@/vue/Composables/Admin/Media/mediaFormat';

/** bench : rendu dans la liste de l'établi Natheo-Atelier */
defineProps<{ state: LogFiles; current: string | null; bench?: boolean }>();

const { t, bootstrap } = useAdminContext();
const route = useRoute();
const now = new Date();
const today = dayOf(now);
const yesterday = dayOf(new Date(now.getFullYear(), now.getMonth(), now.getDate() - 1));
const longDay = new Intl.DateTimeFormat(bootstrap.locale, {
  weekday: 'long',
  day: 'numeric',
  month: 'long',
  year: 'numeric',
});

const dayLabel = (date: string | null): string => {
  if (date === null) return t('log.files.group_undated');
  if (date === today) return t('log.files.period_today');
  if (date === yesterday) return t('log.files.period_yesterday');
  const label = longDay.format(new Date(date + 'T12:00:00'));
  return label.charAt(0).toUpperCase() + label.slice(1);
};
</script>

<template>
  <div v-if="state.loading.value && state.files.value.length === 0" class="p-4"><UiSkeleton :lines="6" /></div>
  <p v-else-if="state.visible.value.length === 0" class="m-0 px-4 py-8 text-center text-sm text-fg-muted">
    {{ t('log.files.empty') }}
  </p>
  <ul v-else class="m-0 min-h-0 flex-1 list-none overflow-auto" :class="bench ? 'pt-0 pr-0 pb-3 pl-2' : 'p-1.5'">
    <li v-for="group in state.groups.value" :key="group.date ?? ''">
      <p class="mx-2 mt-2.5 mb-1 text-xs font-[650] text-fg-subtle first:mt-1" :class="{ 'ml-3': bench }">
        {{ dayLabel(group.date) }}
      </p>
      <ul class="m-0 list-none p-0" :aria-label="dayLabel(group.date)">
        <li
          v-for="file in group.files"
          :key="file.id"
          :class="{ 'atelier-row grid-cols-[minmax(0,1fr)]': bench }"
          :aria-current="bench && file.id === current ? 'true' : undefined"
        >
          <RouterLink
            :to="{ query: { ...route.query, file: file.id } }"
            class="grid grid-cols-[minmax(0,1fr)_auto] gap-x-2.5 gap-y-0.5 text-fg no-underline"
            :class="
              bench
                ? 'after:absolute after:inset-0'
                : [
                    'ui-ring rounded-lg px-2.5 py-2 hover:bg-surface',
                    file.id === current ? 'bg-primary-soft hover:bg-primary-soft' : '',
                  ]
            "
            :aria-current="file.id === current ? 'page' : undefined"
          >
            <span class="flex min-w-0 items-center gap-1.5">
              <b class="font-[650]">{{ t(LOG_CHANNELS[file.channel]) }}</b>
              <UiBadge v-if="file.environment" :dot="false">{{ file.environment }}</UiBadge>
            </span>
            <span class="text-right text-xs text-fg-subtle tabular-nums">{{
              formatSize(file.size, bootstrap.locale)
            }}</span>
            <span class="col-span-2 font-mono text-[11.5px] [overflow-wrap:anywhere] text-fg-subtle">{{
              file.path
            }}</span>
          </RouterLink>
        </li>
      </ul>
    </li>
  </ul>
</template>
