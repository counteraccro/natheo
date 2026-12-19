<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Pages d'authentification : marque, écran courant, pied de page et mosaïque du logo
 */
import { computed, ref, watchEffect } from 'vue';
import { BrandLogo, buildUiLabels, provideUiLabels } from '@ui';
import AuthLogin from '@admin/Auth/AuthLogin.vue';
import AuthForgotPassword from '@admin/Auth/AuthForgotPassword.vue';
import AuthChoosePassword from '@admin/Auth/AuthChoosePassword.vue';
import AuthExpiredLink from '@admin/Auth/AuthExpiredLink.vue';
import { useAuthContext } from '@/vue/Composables/Admin/Auth/useAuthContext';
import type { AuthScreen } from '@/ts/Admin/Auth/AdminAuth.type';

const { bootstrap, t } = useAuthContext();
provideUiLabels(buildUiLabels(t));

const screen = ref<AuthScreen>(bootstrap.screen);
const title = ref('');
const year = new Date().getFullYear();

const component = computed(
  () =>
    ({ login: AuthLogin, forgot: AuthForgotPassword, password: AuthChoosePassword, expired: AuthExpiredLink })[
      screen.value
    ]
);

watchEffect(() => {
  document.title = title.value ? `${title.value} – ${bootstrap.site.name}` : bootstrap.site.name;
});
</script>

<template>
  <div class="grid min-h-screen bg-bg text-fg min-[901px]:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)]">
    <div class="flex min-h-screen flex-col px-[clamp(24px,7vw,104px)] py-7">
      <a :href="bootstrap.site.url" class="flex items-center gap-2.5 text-[15px] font-bold text-fg no-underline">
        <BrandLogo class="size-7" />
        {{ bootstrap.site.name }}
        <span class="font-semibold text-fg-subtle">{{ t('admin_auth.layout.administration') }}</span>
      </a>
      <main class="grid w-full max-w-[420px] flex-1 content-center py-12 min-[901px]:max-w-[380px]">
        <component :is="component" @title="title = $event" @expired="screen = 'expired'" />
      </main>
      <p class="m-0 text-[12.5px] text-fg-subtle">
        {{ t('admin_auth.layout.copyright', { year }) }} ·
        <a :href="bootstrap.site.url" class="text-inherit">{{ t('admin_auth.layout.home') }}</a>
      </p>
    </div>
    <div
      class="auth-art relative hidden overflow-hidden border-l border-line bg-canvas min-[901px]:block"
      aria-hidden="true"
    >
      <div class="auth-mosaic">
        <i class="t1"></i><i class="t2"></i><i class="t2"></i><i class="t3"></i><i class="t3"></i><i class="t4"></i>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Tuiles du logo à grande échelle, rognées par le bord */
.auth-mosaic {
  position: absolute;
  left: 12%;
  bottom: -14%;
  display: grid;
  grid-template-columns: repeat(6, 1fr);
  grid-template-rows: repeat(3, 1fr);
  gap: 2.2vw;
  width: 118%;
  aspect-ratio: 1.15;
}
.auth-mosaic i {
  display: block;
  border-radius: 1.4vw;
}
.auth-mosaic .t1 {
  grid-column: 1 / -1;
  background: color-mix(in oklab, var(--primary) 35%, var(--canvas));
}
.auth-mosaic .t2 {
  grid-column: span 3;
  background: color-mix(in oklab, var(--primary) 70%, var(--canvas));
}
.auth-mosaic .t3 {
  grid-column: span 2;
  background: var(--primary);
}
.auth-mosaic .t4 {
  grid-column: span 2;
  background: var(--info);
}
@media (prefers-reduced-motion: no-preference) {
  .auth-mosaic i {
    animation: settle 0.7s var(--ease) both;
  }
  .auth-mosaic .t2 {
    animation-delay: 0.06s;
  }
  .auth-mosaic .t3 {
    animation-delay: 0.12s;
  }
  .auth-mosaic .t4 {
    animation-delay: 0.18s;
  }
}
@keyframes settle {
  from {
    opacity: 0;
    transform: translateY(24px);
  }
}
</style>
