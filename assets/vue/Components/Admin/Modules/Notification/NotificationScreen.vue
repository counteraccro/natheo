<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écran des notifications : fil classé par jour, filtre des non lues, sélection et actions groupées, actions de ligne
 * au survol, durée de conservation en pied
 */
import { computed, onBeforeUnmount, watchEffect } from 'vue';
import { UiButton, UiIcon } from '@ui';
import NotificationMark from '@admin/Modules/Notification/NotificationMark.vue';
import NotificationToolbar from '@admin/Modules/Notification/NotificationToolbar.vue';
import NotificationEmpty from '@admin/Modules/Notification/NotificationEmpty.vue';
import { notificationLink } from '@admin/Modules/Notification/notificationView';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useNotificationFeed } from '@/vue/Composables/Admin/Notification/useNotificationFeed';
import { NOTIFICATION_DAYS, notificationTime } from '@/vue/Composables/Admin/Notification/notificationDays';
import { formatDateTime } from '@/vue/Composables/Admin/Screen/screenFormat';

const { t, page, bootstrap } = useAdminContext();
const feed = useNotificationFeed();

const current = { title: t('notification.screen.title'), icon: 'bell' as const };
watchEffect(() => (page.value = current));
onBeforeUnmount(() => {
  if (page.value === current) page.value = null;
});

const selecting = computed(() => feed.selected.value.length > 0);
const locale = bootstrap.locale;
</script>

<template>
  <div class="max-w-[820px]">
    <header class="mt-1 mb-[18px] flex flex-wrap items-end gap-4">
      <div class="min-w-0 flex-1">
        <h1 class="m-0 text-2xl font-bold tracking-[-0.015em]">{{ t('notification.screen.title') }}</h1>
        <p class="m-0 mt-1 text-fg-muted">
          {{
            feed.unread.value
              ? t('notification.screen.summary', { unread: feed.unread.value, total: feed.total.value })
              : t('notification.screen.summary_read')
          }}
        </p>
      </div>
      <UiButton size="sm" icon="check" :disabled="!feed.unread.value" @click="feed.readAll()">
        {{ t('notification.screen.read_all') }}
      </UiButton>
    </header>

    <section
      class="overflow-hidden rounded-lg border border-line bg-bg shadow-panel"
      :aria-label="t('notification.screen.title')"
      :aria-busy="feed.loading.value || undefined"
    >
      <div class="flex min-h-[52px] items-center border-b border-line px-3 py-2">
        <NotificationToolbar :feed="feed" />
      </div>

      <template v-if="feed.items.value.length">
        <template v-for="group in feed.groups.value" :key="group.day">
          <h2 class="sticky top-0 z-[1] m-0 bg-bg px-5 pt-3.5 pb-1.5 text-[12.5px] font-[650] text-fg-subtle">
            {{ t(NOTIFICATION_DAYS[group.day]) }}
          </h2>
          <ul class="m-0 list-none p-0 pb-1.5">
            <li
              v-for="notification in group.items"
              :key="notification.id"
              class="notification-row group relative mx-1.5 grid grid-cols-[34px_minmax(0,1fr)] gap-3.5 rounded-[10px] py-3 pr-2.5 pl-3.5"
              :class="
                feed.selected.value.includes(notification.id)
                  ? 'bg-primary-soft shadow-[inset_0_0_0_1px_color-mix(in_srgb,var(--primary)_35%,transparent)]'
                  : notification.read
                    ? 'hover:bg-surface focus-within:bg-surface'
                    : 'bg-[color-mix(in_srgb,var(--primary-soft)_55%,var(--bg))] hover:bg-primary-soft focus-within:bg-primary-soft'
              "
            >
              <NotificationMark
                :notification="notification"
                :checked="feed.selected.value.includes(notification.id)"
                :selecting="selecting"
                @toggle="feed.toggleSelected(notification.id)"
              />
              <div class="min-w-0">
                <p class="m-0 flex items-baseline gap-2.5">
                  <strong
                    class="min-w-0 flex-1 truncate"
                    :class="notification.read ? 'font-semibold text-fg-muted' : 'font-bold text-fg'"
                    >{{ notification.title }}</strong
                  >
                  <time
                    :datetime="notification.createdAt ?? undefined"
                    :title="formatDateTime(notification.createdAt, locale)"
                    class="inline-flex flex-none items-center gap-1.5 text-[12.5px] tabular-nums"
                    :class="notification.read ? 'text-fg-subtle' : 'font-[650] text-primary'"
                  >
                    <span v-if="!notification.read" class="size-[7px] rounded-full bg-primary" aria-hidden="true" />
                    {{ notificationTime(notification.createdAt, locale) }}
                  </time>
                </p>
                <p class="m-0 mt-[3px] max-w-[68ch] leading-normal text-fg-muted">{{ notification.text }}</p>
                <button
                  v-if="notification.link"
                  type="button"
                  class="ui-ring mt-[7px] inline-flex cursor-pointer items-center gap-1 rounded-xs border-0 bg-transparent p-0 text-sm font-[650] text-primary hover:underline"
                  @click="feed.follow(notification)"
                >
                  <UiIcon :name="notificationLink(notification.link).icon" class="size-[15px]" />
                  {{ t(notificationLink(notification.link).label) }}
                </button>
              </div>
              <div
                class="notification-actions absolute top-[7px] right-2 flex gap-0.5 rounded-[9px] bg-raised p-0.5 opacity-0 shadow-overlay group-focus-within:opacity-100 group-hover:opacity-100"
              >
                <UiButton
                  variant="ghost"
                  size="sm"
                  :icon="notification.read ? 'mail' : 'check'"
                  :aria-label="
                    notification.read ? t('notification.screen.mark_unread') : t('notification.screen.mark_read')
                  "
                  :title="notification.read ? t('notification.screen.mark_unread') : t('notification.screen.mark_read')"
                  @click="feed.setRead([notification.id], !notification.read)"
                />
                <UiButton
                  variant="ghost"
                  size="sm"
                  icon="trash"
                  :aria-label="t('notification.screen.delete')"
                  :title="t('notification.screen.delete')"
                  class="hover:text-danger"
                  @click="feed.remove([notification.id])"
                />
              </div>
            </li>
          </ul>
        </template>
        <div v-if="feed.hasMore.value" class="flex justify-center pb-3">
          <UiButton size="sm" :loading="feed.loading.value" @click="feed.loadMore()">
            {{ t('notification.screen.more') }}
          </UiButton>
        </div>
      </template>
      <NotificationEmpty v-else-if="!feed.loading.value" :unread-only="feed.unreadOnly.value" />

      <p
        v-if="feed.purgeDays > 0"
        class="m-0 flex items-center gap-2 border-t border-line px-5 py-3 text-[12.5px] text-fg-subtle"
      >
        <UiIcon name="clock" class="size-4" />
        {{ t('notification.screen.purge', { days: feed.purgeDays }) }}
      </p>
    </section>
  </div>
</template>

<style scoped>
@media (hover: none) {
  .notification-actions {
    position: static;
    grid-column: 2;
    justify-self: start;
    background: none;
    box-shadow: none;
    opacity: 1;
  }
}
</style>
