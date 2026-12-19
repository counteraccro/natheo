<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Confirmation d'une remise à zéro par la saisie du nom de la base
 */
import { computed, ref, watch } from 'vue';
import { UiButton, UiDialog, UiField, UiInput } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdvancedOptions, AdvancedResetName } from '@/vue/Composables/Admin/AdvancedOption/useAdvancedOptions';

const props = defineProps<{ options: AdvancedOptions; action: AdvancedResetName | null }>();
const emit = defineEmits<{ close: [] }>();

const { t } = useAdminContext();
const typed = ref('');
const error = ref<string | null>(null);
const open = computed({
  get: () => props.action !== null,
  set: (value: boolean) => {
    if (!value && props.options.running.value === null) emit('close');
  },
});
const databaseName = computed(() => props.options.state.value?.databaseName ?? '');
const matches = computed(() => typed.value === databaseName.value);

watch(
  () => props.action,
  () => {
    typed.value = '';
    error.value = null;
  }
);

const submit = async (): Promise<void> => {
  if (props.action === null || !matches.value) return;
  error.value = await props.options.reset(props.action, typed.value);
};
</script>

<template>
  <UiDialog
    v-model:open="open"
    :title="
      action === 'reset_database' ? t('advanced_options.reset_database.title') : t('advanced_options.reset_data.title')
    "
    tone="danger"
  >
    <form id="advanced-reset-form" class="flex flex-col gap-4" @submit.prevent="submit">
      <p class="m-0 text-fg-muted">
        {{
          action === 'reset_database'
            ? t('advanced_options.reset_database.text')
            : t('advanced_options.reset_data.text')
        }}
      </p>
      <UiField :label="t('advanced_options.dialog.confirmation', { name: databaseName })" :error="error ?? undefined">
        <UiInput v-model="typed" autocomplete="off" spellcheck="false" class="font-mono" />
      </UiField>
    </form>
    <template #footer>
      <UiButton size="sm" icon="close" :disabled="options.running.value !== null" @click="emit('close')">
        {{ t('advanced_options.dialog.cancel') }}
      </UiButton>
      <UiButton
        size="sm"
        variant="danger"
        icon="trash"
        type="submit"
        form="advanced-reset-form"
        :disabled="!matches"
        :loading="options.running.value === action"
      >
        {{
          action === 'reset_database'
            ? t('advanced_options.reset_database.button')
            : t('advanced_options.reset_data.button')
        }}
      </UiButton>
    </template>
  </UiDialog>
</template>
