<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Connexion : formulaire envoyé au pare-feu, erreur, blocage après trop d'essais, session déjà ouverte
 */
import { ref } from 'vue';
import { UiAlert, UiButton, UiCheckbox, UiField, UiInput, UiPasswordInput } from '@ui';
import AuthHeading from '@admin/Auth/AuthHeading.vue';
import { useAuthContext } from '@/vue/Composables/Admin/Auth/useAuthContext';
import type { AdminAuthLogin } from '@/ts/Admin/Auth/AdminAuth.type';

const emit = defineEmits<{ title: [title: string] }>();

const { bootstrap, t } = useAuthContext();
const login = bootstrap.login as AdminAuthLogin;
const email = ref(login.lastUsername);
const password = ref('');
const remember = ref(false);
const sending = ref(false);

emit('title', t('admin_auth.login.title'));
</script>

<template>
  <AuthHeading :title="t('admin_auth.login.title')" :lead="t('admin_auth.login.lead', { site: bootstrap.site.name })" />

  <div
    v-if="login.connectedAs || login.error || login.throttled || login.passwordChanged"
    class="mb-[22px] flex flex-col gap-3"
  >
    <UiAlert v-if="login.connectedAs" variant="info">
      {{ t('admin_auth.login.connected', { login: login.connectedAs }) }}
      <a :href="bootstrap.urls.logout" class="font-semibold text-primary">{{ t('admin_auth.login.logout') }}</a>
    </UiAlert>
    <UiAlert v-if="login.throttled" variant="warning" :title="t('admin_auth.login.throttled_title')">
      {{ t('admin_auth.login.throttled_text', { minutes: login.throttled }) }}
    </UiAlert>
    <UiAlert v-else-if="login.error" variant="danger">{{ login.error }}</UiAlert>
    <UiAlert v-if="login.passwordChanged" variant="success" :title="t('admin_auth.login.password_changed_title')">
      {{ t('admin_auth.login.password_changed_text') }}
    </UiAlert>
  </div>

  <form method="post" :action="bootstrap.urls.login" class="flex flex-col gap-[18px]" @submit="sending = true">
    <UiField :label="t('admin_auth.login.email')">
      <UiInput
        v-model="email"
        type="email"
        name="email"
        autocomplete="username"
        required
        :autofocus="email === ''"
        class="h-10 text-[15px]"
      />
    </UiField>
    <div class="relative">
      <UiField :label="t('admin_auth.login.password')">
        <UiPasswordInput
          v-model="password"
          name="password"
          autocomplete="current-password"
          required
          :autofocus="email !== ''"
          class="h-10 text-[15px]"
        />
      </UiField>
      <a
        :href="bootstrap.urls.forgot"
        class="absolute top-0 right-0 text-[13px] font-semibold text-primary no-underline hover:underline"
      >
        {{ t('admin_auth.login.forgot') }}
      </a>
    </div>
    <UiCheckbox v-model="remember" name="_remember_me" :label="t('admin_auth.login.remember')" />
    <input type="hidden" name="_csrf_token" :value="login.csrfToken" />
    <UiButton type="submit" variant="primary" icon="login" class="h-[42px] w-full text-[15px]" :loading="sending">
      {{ t('admin_auth.login.submit') }}
    </UiButton>
  </form>
</template>
