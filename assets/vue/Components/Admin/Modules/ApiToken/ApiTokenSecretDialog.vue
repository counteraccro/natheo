<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Valeur d'un token en clair, montrée une seule fois après la création ou la régénération, avec sa copie
 */
import { ref, watch } from 'vue';
import { UiAlert, UiButton, UiDialog, UiIcon } from '@ui';
import { notify } from '@/vue/Composables/Global/toast';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';

const props = defineProps<{ token: string | null }>();
const emit = defineEmits<{ close: [] }>();

const { t } = useAdminContext();
const open = ref(false);
const copied = ref(false);

watch(
  () => props.token,
  (token) => {
    open.value = token !== null;
    copied.value = false;
  },
  { immediate: true }
);

const copy = async (): Promise<void> => {
  try {
    await navigator.clipboard.writeText(props.token ?? '');
    copied.value = true;
  } catch {
    notify('danger', t('api_token.secret.copy_failed'));
  }
};
</script>

<template>
  <UiDialog v-model:open="open" :title="t('api_token.secret.title')" size="lg" @close="emit('close')">
    <template #icon>
      <span class="grid size-8 place-items-center rounded-sm bg-primary-soft text-on-primary-soft" aria-hidden="true">
        <UiIcon name="key" class="size-[18px]" />
      </span>
    </template>
    <p class="m-0 text-fg-muted">{{ t('api_token.secret.text') }}</p>
    <div class="flex items-stretch gap-2">
      <code
        class="block min-w-0 flex-1 rounded-md border border-line bg-surface px-3 py-2.5 font-mono text-[13px] break-all text-fg select-all"
        data-api-token-secret
        >{{ token }}</code
      >
      <UiButton size="sm" :icon="copied ? 'check' : 'copy'" class="self-center" @click="copy">
        {{ copied ? t('api_token.secret.copied') : t('api_token.secret.copy') }}
      </UiButton>
    </div>
    <UiAlert variant="warning">{{ t('api_token.secret.warning') }}</UiAlert>
    <template #footer>
      <UiButton size="sm" variant="primary" icon="check" @click="open = false">
        {{ t('api_token.secret.done') }}
      </UiButton>
    </template>
  </UiDialog>
</template>
