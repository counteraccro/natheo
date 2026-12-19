<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Mot de passe oublié : demande du lien, puis message identique que le compte existe ou non
 */
import { ref } from 'vue';
import { UiAlert, UiButton, UiField, UiForm, UiInput, useFormErrors } from '@ui';
import AuthHeading from '@admin/Auth/AuthHeading.vue';
import AuthLinks from '@admin/Auth/AuthLinks.vue';
import { useAuthContext } from '@/vue/Composables/Admin/Auth/useAuthContext';
import { authFailureOf } from '@/vue/Composables/Admin/Auth/authRequest';

const emit = defineEmits<{ title: [title: string] }>();

const { bootstrap, t, api } = useAuthContext();
const errors = useFormErrors();
const email = ref('');
const sentTo = ref<string | null>(null);
const sending = ref(false);
const failure = ref<'throttled' | 'error' | null>(null);

emit('title', t('admin_auth.forgot.title'));

const submit = async (): Promise<void> => {
  sending.value = true;
  failure.value = null;
  errors.clearAll();
  try {
    await api.post('/password_reset_requests', { email: email.value.trim(), locale: bootstrap.locale });
    sentTo.value = email.value.trim();
  } catch (error) {
    const result = authFailureOf(error);
    if (result.kind === 'violations') {
      errors.set(result.violations);
    } else {
      failure.value = result.kind === 'throttled' ? 'throttled' : 'error';
    }
  } finally {
    sending.value = false;
  }
};

const again = (): void => {
  sentTo.value = null;
};
</script>

<template>
  <template v-if="sentTo !== null">
    <AuthHeading :title="t('admin_auth.forgot.sent_title')">
      {{ t('admin_auth.forgot.sent_lead', { email: sentTo, minutes: bootstrap.resetLifetime }) }}
    </AuthHeading>
    <UiAlert variant="info">{{ t('admin_auth.forgot.sent_help') }}</UiAlert>
    <AuthLinks>
      <a :href="bootstrap.urls.login">{{ t('admin_auth.layout.back_login') }}</a>
      <button type="button" @click="again">{{ t('admin_auth.forgot.again') }}</button>
    </AuthLinks>
  </template>

  <template v-else>
    <AuthHeading :title="t('admin_auth.forgot.title')" :lead="t('admin_auth.forgot.lead')" />
    <UiAlert
      v-if="failure === 'throttled'"
      variant="warning"
      :title="t('admin_auth.forgot.throttled_title')"
      class="mb-[22px]"
    >
      {{ t('admin_auth.layout.retry_later') }}
    </UiAlert>
    <UiAlert v-else-if="failure === 'error'" variant="danger" class="mb-[22px]">
      {{ t('admin_auth.layout.error') }}
    </UiAlert>
    <UiForm :errors="errors" @submit="submit">
      <UiField :label="t('admin_auth.forgot.email')" name="email">
        <UiInput v-model="email" type="email" autocomplete="email" required autofocus class="h-10 text-[15px]" />
      </UiField>
      <UiButton type="submit" variant="primary" icon="send" class="h-[42px] w-full text-[15px]" :loading="sending">
        {{ t('admin_auth.forgot.submit') }}
      </UiButton>
    </UiForm>
    <AuthLinks>
      <a :href="bootstrap.urls.login">{{ t('admin_auth.layout.back_login') }}</a>
    </AuthLinks>
  </template>
</template>
