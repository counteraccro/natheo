<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Compte fondateur, premier utilisateur du back-office
 */
import { UiButton, UiField, UiForm, UiInput, UiPasswordInput } from '@ui';
import InstallFooter from '@/vue/Components/Install/InstallFooter.vue';
import InstallHeading from '@/vue/Components/Install/InstallHeading.vue';
import { useInstallContext } from '@/vue/Composables/Install/useInstallContext';

const { t, installation } = useInstallContext();
const { account, errors, busy } = installation;
</script>

<template>
  <InstallHeading :title="t('installation.account.title')" :lead="t('installation.account.lead')" />
  <slot />
  <UiForm :errors="errors.account" @submit="installation.submitAccount()">
    <UiField :label="t('installation.account.login')" name="login" required>
      <UiInput v-model="account.login" autocomplete="nickname" class="h-10" />
    </UiField>
    <UiField
      :label="t('installation.account.email')"
      :help="t('installation.account.email_help')"
      name="email"
      required
    >
      <UiInput v-model="account.email" type="email" autocomplete="username" class="h-10" />
    </UiField>
    <UiField
      :label="t('installation.account.password')"
      :help="t('installation.account.password_help')"
      name="password"
      required
    >
      <UiPasswordInput v-model="account.password" autocomplete="new-password" class="h-10" />
    </UiField>
    <UiField :label="t('installation.account.confirmation')" name="confirmation" required>
      <UiPasswordInput v-model="account.confirmation" autocomplete="new-password" class="h-10" />
    </UiField>
    <InstallFooter back>
      <UiButton type="submit" variant="primary" class="h-10" :loading="busy">
        {{ t('installation.layout.button_continue') }}
      </UiButton>
    </InstallFooter>
  </UiForm>
</template>
