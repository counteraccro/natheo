<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Changement du mot de passe : mot de passe actuel, nouveau mot de passe affichable, une erreur par règle manquante
 * renvoyée par l'API
 */
import { ref } from 'vue';
import { UiAlert, UiButton, UiField, UiForm, UiIcon, UiInput } from '@ui';
import type { Account } from '@/vue/Composables/Admin/Account/useAccount';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';

const props = defineProps<{ account: Account }>();

const { t } = useAdminContext();
const shown = ref(false);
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
      <div class="relative">
        <UiInput
          v-model="form.password"
          :type="shown ? 'text' : 'password'"
          autocomplete="new-password"
          class="pr-10"
        />
        <button
          type="button"
          class="ui-ring absolute top-1/2 right-1.5 grid size-7 -translate-y-1/2 cursor-pointer place-items-center rounded-sm border-0 bg-transparent text-fg-subtle hover:text-fg"
          :aria-pressed="shown"
          :aria-label="shown ? t('user.account.password_hide') : t('user.account.password_show')"
          @click="shown = !shown"
        >
          <UiIcon :name="shown ? 'eye-slash' : 'eye'" class="size-4" />
        </button>
      </div>
    </UiField>
    <UiAlert variant="info">{{ t('user.account.password_sessions') }}</UiAlert>
    <div>
      <UiButton type="submit" size="sm" variant="primary" icon="lock" :loading="account.passwordSaving.value">
        {{ t('user.account.password_save') }}
      </UiButton>
    </div>
  </UiForm>
</template>
