<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Accès à un compte enregistré : envoi du lien de réinitialisation du mot de passe et connexion en tant que
 * l'utilisateur, actions immédiates hors du formulaire
 */
import { computed, ref } from 'vue';
import { UiButton, UiIcon } from '@ui';
import { notify } from '@/vue/Composables/Global/toast';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';
import type { AdminUser } from '@/ts/Admin/Api/AdminUser.type';

const props = defineProps<{ data: Partial<AdminUser>; screen: FormScreenState<AdminUser> }>();

const { t, api, bootstrap } = useAdminContext();
const sending = ref(false);
const sent = ref(false);
const permissions = computed(() => props.data.permissions);
const impersonateUrl = computed(() =>
  bootstrap.urls.impersonate && props.data.id ? bootstrap.urls.impersonate.replace(/\/0$/, `/${props.data.id}`) : null
);

const resetPassword = async (): Promise<void> => {
  sending.value = true;
  try {
    const result = await api.post<{ mailSent: boolean }>('/admin/user_password_resets', {
      user: `${bootstrap.api.prefix}/admin/users/${props.data.id}`,
    });
    if (result.mailSent) {
      sent.value = true;
      notify('success', t('user.notify.reset_sent', { email: props.data.email ?? '' }));
    } else {
      notify('danger', t('user.notify.reset_failed'));
    }
  } catch (caught) {
    const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
    notify('danger', error.title, error.detail ?? undefined);
  } finally {
    sending.value = false;
  }
};
</script>

<template>
  <ul class="m-0 flex list-none flex-col p-0">
    <li class="flex flex-wrap items-center gap-4 py-3 first:pt-0">
      <span class="min-w-[220px] flex-1">
        <span class="block font-[650] text-fg">{{ t('user.editor.reset_title') }}</span>
        <span class="mt-0.5 block text-[13px] text-fg-muted">
          {{ t('user.editor.reset_help', { email: data.email ?? '' }) }}
        </span>
        <span v-if="data.disabled" class="mt-0.5 block text-[13px] text-fg-subtle">
          {{ t('user.editor.access_disabled') }}
        </span>
      </span>
      <span v-if="sent" class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-success" role="status">
        <UiIcon name="check-circle" class="size-4" />
        {{ t('user.editor.reset_sent') }}
      </span>
      <UiButton
        v-else
        size="sm"
        icon="mail"
        :loading="sending"
        :disabled="!permissions?.resetPassword"
        @click="resetPassword"
      >
        {{ t('user.editor.reset_button') }}
      </UiButton>
    </li>
    <li v-if="impersonateUrl" class="flex flex-wrap items-center gap-4 border-t border-line py-3 last:pb-0">
      <span class="min-w-[220px] flex-1">
        <span class="block font-[650] text-fg">{{
          t('user.editor.impersonate_title', { login: data.login ?? '' })
        }}</span>
        <span class="mt-0.5 block text-[13px] text-fg-muted">{{ t('user.editor.impersonate_help') }}</span>
      </span>
      <UiButton
        size="sm"
        icon="login"
        :href="permissions?.impersonate ? impersonateUrl : undefined"
        :disabled="!permissions?.impersonate"
      >
        {{ t('user.editor.impersonate_button') }}
      </UiButton>
    </li>
  </ul>
</template>
