<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Valeur d'un token enregistré : régénération après confirmation, et affichage unique de la valeur créée ou
 * régénérée
 */
import { computed, ref } from 'vue';
import { UiButton } from '@ui';
import ApiTokenSecretDialog from '@admin/Modules/ApiToken/ApiTokenSecretDialog.vue';
import { pendingSecret, secretOf } from '@admin/Modules/ApiToken/apiTokenSecret';
import { notify } from '@/vue/Composables/Global/toast';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useConfirm } from '@/vue/Composables/Admin/useConfirm';
import type { FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';
import type { AdminApiToken } from '@/ts/Admin/Api/AdminApiToken.type';

const props = defineProps<{ data: Partial<AdminApiToken>; screen: FormScreenState<AdminApiToken> }>();

const { t, api, bootstrap } = useAdminContext();
const { confirm } = useConfirm();
const regenerating = ref(false);

// Gardée hors du composant : la fiche est remontée entre la création et l'édition
const secret = computed(() => secretOf(props.data.id));

const regenerate = async (): Promise<void> => {
  const confirmed = await confirm({
    title: t('api_token.editor.regenerate_confirm', { label: props.data.name ?? '' }),
    message: t('api_token.editor.regenerate_help'),
    icon: 'refresh',
    confirmLabel: t('api_token.editor.regenerate_button'),
    confirmIcon: 'refresh',
  });
  if (!confirmed) return;
  regenerating.value = true;
  try {
    const path = `/admin/api_tokens/${props.data.id}`;
    const result = await api.post<{ token: string }>('/admin/api_token_regenerations', {
      apiToken: `${bootstrap.api.prefix}${path}`,
    });
    pendingSecret.value = { id: props.data.id!, token: result.token };
    // La régénération change la date du token, donc sa version
    props.screen.resource.etag.value = (await api.getResource<AdminApiToken>(path)).etag;
  } catch (caught) {
    const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
    notify('danger', error.title, error.detail ?? undefined);
  } finally {
    regenerating.value = false;
  }
};
</script>

<template>
  <ul class="m-0 flex list-none flex-col p-0">
    <li class="flex flex-wrap items-center gap-4">
      <span class="min-w-[220px] flex-1">
        <span class="block font-[650] text-fg">{{ t('api_token.editor.regenerate_title') }}</span>
        <span class="mt-0.5 block text-[13px] text-fg-muted">{{ t('api_token.editor.regenerate_help') }}</span>
      </span>
      <UiButton size="sm" icon="refresh" :loading="regenerating" :disabled="!screen.canEdit.value" @click="regenerate">
        {{ t('api_token.editor.regenerate_button') }}
      </UiButton>
    </li>
  </ul>
  <ApiTokenSecretDialog :token="secret" @close="pendingSecret = null" />
</template>
