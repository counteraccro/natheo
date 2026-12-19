<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Profil de l'utilisateur : avatar envoyé aussitôt, adresse email en lecture, login, nom et présentation enregistrés
 * par le bouton du formulaire
 */
import { computed, ref } from 'vue';
import { UiButton, UiField, UiForm, UiInput, UiTextarea } from '@ui';
import AccountAvatar from '@admin/Modules/MyAccount/AccountAvatar.vue';
import { AVATAR_ACCEPT, type Account } from '@/vue/Composables/Admin/Account/useAccount';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';

const props = defineProps<{ account: Account }>();

const { t } = useAdminContext();
const { data, errors, saving } = props.account.resource;
const file = ref<HTMLInputElement | null>(null);
const avatarError = computed(() => props.account.avatarErrors.messagesFor('file'));
const displayName = computed(() =>
  data.value ? [data.value.firstname, data.value.lastname].filter(Boolean).join(' ') || data.value.login : ''
);

const pick = (event: Event): void => {
  const input = event.target as HTMLInputElement;
  const chosen = input.files?.[0];
  input.value = '';
  if (chosen) void props.account.uploadAvatar(chosen);
};
</script>

<template>
  <div v-if="data" class="flex flex-col gap-[18px]">
    <div class="flex flex-wrap items-center gap-4">
      <AccountAvatar :src="account.avatar.value" :name="displayName" size="lg" />
      <div class="flex min-w-0 flex-1 flex-col gap-2">
        <div class="flex flex-wrap gap-2">
          <UiButton size="sm" icon="upload" :loading="account.avatarBusy.value" @click="file?.click()">
            {{ account.avatar.value ? t('user.account.avatar_change') : t('user.account.avatar_add') }}
          </UiButton>
          <UiButton
            v-if="account.avatar.value"
            size="sm"
            variant="ghost"
            icon="trash"
            class="text-danger"
            :disabled="account.avatarBusy.value"
            @click="account.removeAvatar()"
          >
            {{ t('user.account.avatar_remove') }}
          </UiButton>
        </div>
        <p v-if="avatarError.length" class="m-0 text-[13px] text-danger" role="alert">{{ avatarError.join(' ') }}</p>
        <p v-else class="m-0 text-[13px] text-fg-subtle">{{ t('user.account.avatar_help') }}</p>
        <input
          ref="file"
          type="file"
          class="sr-only"
          tabindex="-1"
          :accept="AVATAR_ACCEPT"
          :aria-label="t('user.account.avatar_add')"
          @change="pick"
        />
      </div>
    </div>

    <UiForm :errors="errors" id-prefix="account" class="flex flex-col gap-[18px]" @submit="account.saveProfile()">
      <UiField :label="t('user.account.email')" :help="t('user.account.email_help')">
        <UiInput :model-value="data.email" type="email" readonly />
      </UiField>
      <UiField :label="t('user.account.login')" name="login" :help="t('user.account.login_help')">
        <UiInput v-model="data.login" :maxlength="100" autocomplete="username" />
      </UiField>
      <div class="grid grid-cols-2 gap-4 max-sm:grid-cols-1">
        <UiField :label="t('user.account.firstname')" name="firstname">
          <UiInput v-model="data.firstname" :maxlength="100" autocomplete="given-name" />
        </UiField>
        <UiField :label="t('user.account.lastname')" name="lastname">
          <UiInput v-model="data.lastname" :maxlength="100" autocomplete="family-name" />
        </UiField>
      </div>
      <UiField :label="t('user.account.presentation')" name="description" :help="t('user.account.presentation_help')">
        <UiTextarea v-model="data.description" :maxlength="255" counter :rows="3" />
      </UiField>
      <div>
        <UiButton type="submit" size="sm" variant="primary" icon="check" :loading="saving">
          {{ t('user.account.profile_save') }}
        </UiButton>
      </div>
    </UiForm>
  </div>
</template>
