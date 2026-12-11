<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Barre du fil : filtre « Non lues / Toutes » avec les nombres, actions groupées dès qu'une notification est cochée
 */
import { UiButton } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { NotificationFeed } from '@/vue/Composables/Admin/Notification/useNotificationFeed';

defineProps<{ feed: NotificationFeed; compact?: boolean }>();

const { t } = useAdminContext();
</script>

<template>
  <div
    v-if="feed.selected.value.length"
    class="flex w-full flex-wrap items-center gap-1"
    :class="compact ? 'rounded-[9px] bg-primary-soft p-1' : ''"
    role="region"
    :aria-label="t('notification.screen.selected', { count: feed.selected.value.length })"
  >
    <strong class="mr-2 pl-1 text-sm">{{
      t('notification.screen.selected', { count: feed.selected.value.length })
    }}</strong>
    <UiButton variant="ghost" size="sm" icon="check" @click="feed.setRead(feed.selected.value, true)">
      {{ t('notification.screen.bulk_read') }}
    </UiButton>
    <UiButton variant="ghost" size="sm" icon="mail" @click="feed.setRead(feed.selected.value, false)">
      {{ t('notification.screen.bulk_unread') }}
    </UiButton>
    <UiButton variant="danger-soft" size="sm" icon="trash" @click="feed.remove(feed.selected.value)">
      {{ t('notification.screen.delete') }}
    </UiButton>
    <UiButton variant="ghost" size="sm" class="ml-auto" @click="feed.selected.value = []">
      {{ t('notification.screen.clear') }}
    </UiButton>
  </div>
  <div
    v-else
    class="flex gap-0.5 rounded-[9px] bg-surface p-[3px]"
    role="group"
    :aria-label="t('notification.screen.filter_label')"
  >
    <button
      v-for="choice in [
        { unread: true, label: t('notification.screen.filter_unread'), count: feed.unread.value },
        { unread: false, label: t('notification.screen.filter_all'), count: feed.total.value },
      ]"
      :key="String(choice.unread)"
      type="button"
      :aria-pressed="feed.unreadOnly.value === choice.unread"
      class="group ui-ring inline-flex h-[30px] cursor-pointer items-center gap-[7px] rounded-[7px] border-0 bg-transparent pr-2 pl-3 text-sm font-semibold text-fg-muted aria-pressed:bg-bg aria-pressed:text-fg aria-pressed:shadow-[0_1px_2px_rgb(0_0_0/0.08),0_0_0_1px_var(--line)]"
      @click="feed.setUnreadOnly(choice.unread)"
    >
      {{ choice.label }}
      <span
        class="min-w-5 rounded-full bg-bg px-1.5 text-center text-[11.5px] leading-5 font-bold text-fg-muted tabular-nums group-aria-pressed:bg-primary group-aria-pressed:text-on-primary"
        >{{ choice.count }}</span
      >
    </button>
  </div>
</template>
