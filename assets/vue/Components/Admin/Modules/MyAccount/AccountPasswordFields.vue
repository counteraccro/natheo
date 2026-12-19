<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Changement du mot de passe : mot de passe actuel, nouveau mot de passe affichable, une erreur par règle manquante
 * renvoyée par l'API
 */
import { UiAlert, UiButton, UiField, UiForm, UiInput, UiPasswordInput } from '@ui';
import type { Account } from '@/vue/Composables/Admin/Account/useAccount';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';

const props = defineProps<{ account: Account }>();

const { t } = useAdminContext();
const form = props.account.password;
</script>

<template>
  <UiForm
    :errors="account.passwordErrors"
    id-prefix="password"
    class="flex flex-col gap-[18px]"
    @submit="account.changePassword()"
  >
    <UiField :label="t('user.account.password_current')" name="currentPassword" required>
      <UiInput v-model="form.currentPassword" type="password" autocomplete="current-password" />
    </UiField>
    <UiField :label="t('user.account.password_new')" name="password" :help="t('user.account.password_help')" required>
      <UiPasswordInput v-model="form.password" autocomplete="new-password" />
    </UiField>
    <UiAlert variant="info">{{ t('user.account.password_sessions') }}</UiAlert>
    <div>
      <UiButton type="submit" size="sm" variant="primary" icon="lock" :loading="account.passwordSaving.value">
        {{ t('user.account.password_save') }}
      </UiButton>
    </div>
  </UiForm>
</template>
