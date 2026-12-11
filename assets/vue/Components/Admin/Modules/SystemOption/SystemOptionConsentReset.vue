<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Nouvelle demande de consentement à tous les visiteurs, avec la date de la dernière demande
 */
import { computed } from 'vue';
import { UiButton, UiIcon } from '@ui';
import { formatDateTime } from '@/vue/Composables/Admin/Screen/screenFormat';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminOption } from '@/ts/Admin/Api/AdminOption.type';

const props = defineProps<{ option: AdminOption; disabled?: boolean }>();
const emit = defineEmits<{ reset: [] }>();

const { t, bootstrap } = useAdminContext();
const when = computed(() =>
  typeof props.option.value === 'string' && props.option.value !== ''
    ? t('option_system.consent_reset.last', { date: formatDateTime(props.option.value, bootstrap.locale) })
    : t('option_system.consent_reset.never')
);
</script>

<template>
  <div class="flex max-w-[760px] flex-wrap items-center justify-between gap-x-6 gap-y-2.5">
    <div class="min-w-0 flex-[1_1_300px]">
      <span class="block text-[13.5px] font-semibold text-fg">{{ option.label }}</span>
      <span v-if="option.help" class="mt-0.5 block text-[12.5px] text-fg-subtle">{{ option.help }}</span>
      <span class="mt-1.5 inline-flex items-center gap-1.5 text-[12.5px] font-medium text-fg-muted">
        <UiIcon name="clock" class="size-4" />
        {{ when }}
      </span>
    </div>
    <UiButton variant="secondary" size="sm" icon="refresh" :disabled="disabled" @click="emit('reset')">
      {{ t('option_system.consent_reset.button') }}
    </UiButton>
  </div>
</template>
