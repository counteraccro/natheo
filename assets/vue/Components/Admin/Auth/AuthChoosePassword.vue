<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Choix du mot de passe depuis le lien reçu : une erreur par règle manquante, connexion ensuite
 */
import { ref } from 'vue';
import { UiAlert, UiButton, UiField, UiForm, UiPasswordInput, useFormErrors } from '@ui';
import AuthHeading from '@admin/Auth/AuthHeading.vue';
import AuthLinks from '@admin/Auth/AuthLinks.vue';
import { useAuthContext } from '@/vue/Composables/Admin/Auth/useAuthContext';
import { authFailureOf } from '@/vue/Composables/Admin/Auth/authRequest';
import type { AdminAuthPassword } from '@/ts/Admin/Auth/AdminAuth.type';

const emit = defineEmits<{ title: [title: string]; expired: [] }>();

const { bootstrap, t, api } = useAuthContext();
const data = bootstrap.password as AdminAuthPassword;
const errors = useFormErrors();
const password = ref('');
const sending = ref(false);
const failure = ref<'throttled' | 'error' | null>(null);

const title = data.isNew ? t('admin_auth.password.title_new') : t('admin_auth.password.title_reset');
emit('title', title);

const submit = async (): Promise<void> => {
  sending.value = true;
  failure.value = null;
  errors.clearAll();
  try {
    await api.post('/password_resets', { key: data.key, password: password.value });
    window.location.assign(`${bootstrap.urls.login}?password=changed`);
  } catch (error) {
    sending.value = false;
    const result = authFailureOf(error);
    if (result.kind === 'violations') {
      errors.set(result.violations);
    } else if (result.kind === 'not_found') {
      emit('expired');
    } else {
      failure.value = result.kind;
    }
  }
};
</script>

<template>
  <AuthHeading
    :title="title"
    :lead="
      data.isNew
        ? t('admin_auth.password.lead_new', { login: data.login, site: bootstrap.site.name })
        : t('admin_auth.password.lead_reset', { login: data.login })
    "
  />
  <UiAlert
    v-if="failure === 'throttled'"
    variant="warning"
    :title="t('admin_auth.password.throttled_title')"
    class="mb-[22px]"
  >
    {{ t('admin_auth.layout.retry_later') }}
  </UiAlert>
  <UiAlert v-else-if="failure === 'error'" variant="danger" class="mb-[22px]">
    {{ t('admin_auth.layout.error') }}
  </UiAlert>
  <UiForm :errors="errors" @submit="submit">
    <input type="text" name="username" autocomplete="username" :value="data.login" hidden />
    <UiField
      :label="data.isNew ? t('admin_auth.password.label_new') : t('admin_auth.password.label_reset')"
      name="password"
      :help="t('admin_auth.password.help')"
    >
      <UiPasswordInput v-model="password" autocomplete="new-password" required autofocus class="h-10 text-[15px]" />
    </UiField>
    <UiButton type="submit" variant="primary" icon="lock" class="h-[42px] w-full text-[15px]" :loading="sending">
      {{ data.isNew ? t('admin_auth.password.submit_new') : t('admin_auth.password.submit_reset') }}
    </UiButton>
  </UiForm>
  <AuthLinks>
    <a :href="bootstrap.urls.login">{{ t('admin_auth.layout.back_login') }}</a>
  </AuthLinks>
</template>
