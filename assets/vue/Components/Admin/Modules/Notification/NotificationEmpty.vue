<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fil vide : tout est lu, ou aucune notification
 */
import { UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';

defineProps<{ unreadOnly: boolean }>();

const { t } = useAdminContext();
</script>

<template>
  <div class="grid justify-items-center gap-1.5 px-6 py-[52px] text-center text-fg-muted">
    <UiIcon name="check-circle" class="size-[30px] text-success" />
    <strong class="text-md text-fg">{{
      unreadOnly ? t('notification.screen.empty_unread_title') : t('notification.screen.empty_title')
    }}</strong>
    <p class="m-0 max-w-[40ch]">
      {{ unreadOnly ? t('notification.screen.empty_unread_text') : t('notification.screen.empty_text') }}
    </p>
  </div>
</template>
