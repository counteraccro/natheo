<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rendu Natheo-Atelier des notifications : fil classé par jour dans la liste de l'établi, notification ouverte dans
 * le volet ; l'ouvrir la marque lue
 */
import { computed, onBeforeUnmount, ref, watchEffect } from 'vue';
import { UiButton, UiIcon } from '@ui';
import NotificationMark from '@admin/Modules/Notification/NotificationMark.vue';
import NotificationToolbar from '@admin/Modules/Notification/NotificationToolbar.vue';
import NotificationEmpty from '@admin/Modules/Notification/NotificationEmpty.vue';
import {
  NOTIFICATION_CATEGORIES,
  NOTIFICATION_LEVELS,
  notificationLink,
} from '@admin/Modules/Notification/notificationView';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useNotificationFeed } from '@/vue/Composables/Admin/Notification/useNotificationFeed';
import { NOTIFICATION_DAYS, notificationTime } from '@/vue/Composables/Admin/Notification/notificationDays';
import { formatDateTime } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { AdminNotification } from '@/ts/Admin/Api/AdminNotification.type';

const { t, page, bootstrap } = useAdminContext();
const feed = useNotificationFeed();

const current = { title: t('notification.screen.title'), icon: 'bell' as const };
watchEffect(() => (page.value = current));
onBeforeUnmount(() => {
  if (page.value === current) page.value = null;
});

const locale = bootstrap.locale;
const selecting = computed(() => feed.selected.value.length > 0);
const picked = ref<number | null>(null);
const opened = computed(() => feed.items.value.find((item) => item.id === picked.value) ?? null);

const open = (notification: AdminNotification): void => {
  picked.value = notification.id;
  void feed.open(notification);
};
</script>

<template>
  <section class="flex min-h-0 flex-col border-r border-line bg-bench" aria-labelledby="atelier-notification-title">
    <div class="flex items-center gap-2 pt-4 pr-3.5 pb-2.5 pl-[18px]">
      <h1 id="atelier-notification-title" class="m-0 flex-1 text-[15px] font-[650]">
        {{ t('notification.screen.title') }}
        <span class="font-medium text-fg-subtle">{{ feed.total.value }}</span>
      </h1>
      <UiButton
        size="sm"
        icon="check"
        :disabled="!feed.unread.value"
        :title="t('notification.screen.read_all')"
        @click="feed.readAll()"
      >
        {{ t('notification.screen.read_all_short') }}
      </UiButton>
    </div>
    <div class="flex min-h-[44px] items-center pr-3.5 pb-2.5 pl-[18px]">
      <NotificationToolbar :feed="feed" compact />
    </div>

    <ul
      v-if="feed.items.value.length"
      class="m-0 min-h-0 flex-1 list-none overflow-auto pt-0 pr-0 pb-3 pl-2"
      :aria-busy="feed.loading.value || undefined"
      :aria-label="t('notification.screen.title')"
    >
      <template v-for="group in feed.groups.value" :key="group.day">
        <li class="pt-3.5 pr-3.5 pb-1.5 pl-3 text-[12.5px] font-[650] text-fg-subtle">
          {{ t(NOTIFICATION_DAYS[group.day]) }}
        </li>
        <li
          v-for="notification in group.items"
          :key="notification.id"
          class="atelier-row notification-row grid-cols-[34px_minmax(0,1fr)] items-start"
          :class="{ 'bg-primary-soft': feed.selected.value.includes(notification.id) }"
          :aria-current="notification.id === picked ? 'true' : undefined"
        >
          <NotificationMark
            :notification="notification"
            :checked="feed.selected.value.includes(notification.id)"
            :selecting="selecting"
            @toggle="feed.toggleSelected(notification.id)"
          />
          <a
            href="#"
            class="block min-w-0 text-fg no-underline after:absolute after:inset-0"
            @click.prevent="open(notification)"
          >
            <span class="flex items-baseline gap-2.5">
              <strong
                class="min-w-0 flex-1 truncate text-[13.5px]"
                :class="notification.read ? 'font-semibold text-fg-muted' : 'font-bold'"
                >{{ notification.title }}</strong
              >
              <time
                :datetime="notification.createdAt ?? undefined"
                class="inline-flex flex-none items-center gap-1.5 text-xs tabular-nums"
                :class="notification.read ? 'text-fg-subtle' : 'font-[650] text-primary'"
              >
                <span v-if="!notification.read" class="size-[7px] rounded-full bg-primary" aria-hidden="true" />
                {{ notificationTime(notification.createdAt, locale) }}
              </time>
            </span>
            <span class="mt-0.5 line-clamp-2 text-[12.5px] font-medium text-fg-muted">{{ notification.text }}</span>
          </a>
        </li>
      </template>
      <li v-if="feed.hasMore.value" class="flex justify-center pt-2">
        <UiButton size="sm" :loading="feed.loading.value" @click="feed.loadMore()">
          {{ t('notification.screen.more') }}
        </UiButton>
      </li>
    </ul>
    <div v-else-if="!feed.loading.value" class="flex-1">
      <NotificationEmpty :unread-only="feed.unreadOnly.value" />
    </div>

    <p
      v-if="feed.purgeDays > 0"
      class="m-0 flex items-center gap-2 border-t border-line px-[18px] pt-2.5 pb-3 text-[12.5px] text-fg-subtle"
    >
      <UiIcon name="clock" class="size-4" />
      {{ t('notification.screen.purge', { days: feed.purgeDays }) }}
    </p>
  </section>

  <div class="min-h-0 min-w-0 overflow-auto bg-bg max-[860px]:hidden" aria-live="polite">
    <p v-if="!opened" class="m-0 px-10 pt-10 text-fg-subtle">{{ t('notification.screen.pane_empty') }}</p>
    <article v-else class="max-w-[680px] px-10 pt-10 pb-16 max-md:px-5">
      <NotificationMark :notification="opened" big />
      <p class="mt-[18px] mb-2 flex items-center gap-2 text-[13px] font-[650] text-fg-muted">
        {{ t(NOTIFICATION_CATEGORIES[opened.category]?.label ?? NOTIFICATION_CATEGORIES.admin.label) }}
        <span class="rounded-full bg-surface px-2 py-px font-semibold text-fg-subtle">{{
          t(NOTIFICATION_LEVELS[opened.level]?.label ?? NOTIFICATION_LEVELS.info.label)
        }}</span>
      </p>
      <h2 class="m-0 text-[26px] leading-tight font-bold tracking-[-0.02em]">{{ opened.title }}</h2>
      <p class="mt-1.5 mb-0 text-[13px] text-fg-subtle">{{ formatDateTime(opened.createdAt, locale) }}</p>
      <p class="mt-[22px] mb-0 text-base leading-relaxed">{{ opened.text }}</p>
      <div class="mt-[22px] flex flex-wrap gap-2">
        <UiButton
          v-if="opened.link"
          variant="primary"
          size="sm"
          :icon="notificationLink(opened.link).icon"
          @click="feed.follow(opened)"
        >
          {{ t(notificationLink(opened.link).label) }}
        </UiButton>
        <UiButton size="sm" :icon="opened.read ? 'mail' : 'check'" @click="feed.setRead([opened.id], !opened.read)">
          {{ opened.read ? t('notification.screen.mark_unread') : t('notification.screen.mark_read') }}
        </UiButton>
        <UiButton variant="danger-soft" size="sm" icon="trash" @click="feed.remove([opened.id])">
          {{ t('notification.screen.delete') }}
        </UiButton>
      </div>
    </article>
  </div>
</template>
