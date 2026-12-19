<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Valeur enregistrée par un autre compte pendant la saisie : garder sa valeur ou reprendre celle enregistrée
 */
import { computed } from 'vue';
import { UiAlert, UiButton } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminOption } from '@/ts/Admin/Api/AdminOption.type';

const props = defineProps<{ option: AdminOption; disabled?: boolean }>();
const emit = defineEmits<{ keep: []; take: [] }>();

const { t } = useAdminContext();
const message = computed(() => {
  const { option } = props;
  if (typeof option.value === 'boolean') {
    return t('option_system.conflict.message_boolean', { state: option.value ? 'on' : 'off' });
  }
  const value =
    option.translations.length > 0
      ? (option.translations[0]?.value ?? '')
      : (option.choices.find((choice) => choice.value === option.value)?.label ?? option.value ?? '');
  return value.trim() === ''
    ? t('option_system.conflict.message_empty')
    : t('option_system.conflict.message', { value });
});
</script>

<template>
  <UiAlert variant="warning" role="alert">
    <p class="m-0 text-fg">{{ message }}</p>
    <div class="mt-2.5 flex flex-wrap gap-2">
      <UiButton variant="secondary" size="sm" :disabled="disabled" @click="emit('keep')">
        {{ t('option_system.conflict.keep') }}
      </UiButton>
      <UiButton variant="secondary" size="sm" :disabled="disabled" @click="emit('take')">
        {{ t('option_system.conflict.take') }}
      </UiButton>
    </div>
  </UiAlert>
</template>
