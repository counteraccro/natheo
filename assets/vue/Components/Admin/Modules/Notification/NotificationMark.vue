<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Pastille d'une notification : icône de sa catégorie teintée par son niveau ; la case de sélection la remplace au
 * survol de la ligne, au focus, quand elle est cochée ou pendant une sélection
 */
import { computed } from 'vue';
import { UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { NOTIFICATION_CATEGORIES, NOTIFICATION_LEVELS } from '@admin/Modules/Notification/notificationView';
import type { AdminNotification } from '@/ts/Admin/Api/AdminNotification.type';

const props = defineProps<{ notification: AdminNotification; checked?: boolean; selecting?: boolean; big?: boolean }>();
const emit = defineEmits<{ toggle: [] }>();

const { t } = useAdminContext();
const category = computed(() => NOTIFICATION_CATEGORIES[props.notification.category] ?? NOTIFICATION_CATEGORIES.admin);
const level = computed(() => NOTIFICATION_LEVELS[props.notification.level] ?? NOTIFICATION_LEVELS.info);
const tone = computed(
  () => level.value.tone || (props.notification.read ? 'bg-surface text-fg-muted' : 'bg-bg text-primary')
);
const title = computed(() => `${t(category.value.label)}, ${t(level.value.label)}`);
</script>

<template>
  <span v-if="big" class="grid size-[52px] place-items-center rounded-[14px]" :class="tone" :title="title">
    <UiIcon :name="category.icon" class="size-6" />
  </span>
  <span
    v-else
    class="notification-mark relative grid size-[34px] place-items-center"
    :data-selecting="selecting || undefined"
  >
    <span class="notification-icon grid size-[34px] place-items-center rounded-full" :class="tone" :title="title">
      <UiIcon :name="category.icon" class="size-4" />
    </span>
    <input
      type="checkbox"
      class="notification-check absolute inset-0 z-10 m-auto size-[18px] cursor-pointer accent-primary"
      :checked="checked"
      :aria-label="t('notification.screen.select', { title: notification.title })"
      @change="emit('toggle')"
    />
  </span>
</template>

<style>
/* Non scopé : les règles lisent le survol de la ligne, hors du composant */
.notification-check {
  opacity: 0;
}
.notification-row:hover .notification-check,
.notification-check:focus-visible,
.notification-check:checked,
[data-selecting] .notification-check {
  opacity: 1;
}
.notification-row:hover .notification-icon,
.notification-mark:has(.notification-check:focus-visible) .notification-icon,
.notification-mark:has(.notification-check:checked) .notification-icon,
[data-selecting] .notification-icon {
  opacity: 0;
}
@media (hover: none) {
  .notification-check {
    opacity: 1;
  }
  .notification-icon {
    opacity: 0;
  }
}
</style>
