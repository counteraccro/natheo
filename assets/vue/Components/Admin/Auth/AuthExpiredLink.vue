<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lien de choix du mot de passe expiré ou déjà utilisé
 */
import { UiButton } from '@ui';
import AuthHeading from '@admin/Auth/AuthHeading.vue';
import AuthLinks from '@admin/Auth/AuthLinks.vue';
import { useAuthContext } from '@/vue/Composables/Admin/Auth/useAuthContext';

const emit = defineEmits<{ title: [title: string] }>();

const { bootstrap, t } = useAuthContext();

emit('title', t('admin_auth.expired.title'));
</script>

<template>
  <AuthHeading
    :title="t('admin_auth.expired.title')"
    :lead="t('admin_auth.expired.lead', { minutes: bootstrap.resetLifetime })"
  />
  <UiButton :href="bootstrap.urls.forgot" variant="primary" icon="send" class="h-[42px] w-full text-[15px]">
    {{ t('admin_auth.expired.submit') }}
  </UiButton>
  <AuthLinks>
    <a :href="bootstrap.urls.login">{{ t('admin_auth.layout.back_login') }}</a>
  </AuthLinks>
</template>
