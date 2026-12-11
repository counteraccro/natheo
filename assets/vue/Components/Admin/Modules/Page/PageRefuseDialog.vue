<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Refus d'une page soumise à validation : motif facultatif transmis à l'auteur de la soumission
 */
import { ref, watch } from 'vue';
import { UiButton, UiDialog, UiField, UiTextarea } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { PAGE_LIMITS } from '@/vue/Composables/Admin/Page/pageContent';

defineProps<{ busy: boolean }>();
const open = defineModel<boolean>('open', { default: false });
const emit = defineEmits<{ refuse: [reason: string] }>();

const { t } = useAdminContext();
const reason = ref('');
watch(open, (value) => {
  if (value) reason.value = '';
});
</script>

<template>
  <UiDialog v-model:open="open" :title="t('page.dialog.refuse_title')" tone="danger">
    <div class="flex flex-col gap-4">
      <p class="m-0 text-fg-muted">{{ t('page.dialog.refuse_text') }}</p>
      <UiField :label="t('page.dialog.refuse_reason')" :help="t('page.dialog.refuse_reason_help')">
        <UiTextarea v-model="reason" :rows="4" :maxlength="PAGE_LIMITS.reason" :counter="true" />
      </UiField>
    </div>
    <template #footer>
      <UiButton size="sm" icon="close" @click="open = false">{{ t('page.dialog.cancel') }}</UiButton>
      <UiButton size="sm" variant="danger" icon="x-circle" :loading="busy" @click="emit('refuse', reason.trim())">
        {{ t('page.dialog.refuse_confirm') }}
      </UiButton>
    </template>
  </UiDialog>
</template>
