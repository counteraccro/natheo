<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Page d'installation : plan des étapes formé par les blocs du logo, barre du haut et écran courant
 */
import { computed, onMounted, watchEffect } from 'vue';
import { AdminAppearanceMenu, BrandLogo, UiAlert, UiSelect, provideUiLabels } from '@ui';
import InstallPlan from '@/vue/Components/Install/InstallPlan.vue';
import InstallProgressLogo from '@/vue/Components/Install/InstallProgressLogo.vue';
import InstallChecks from '@/vue/Components/Install/InstallChecks.vue';
import InstallDatabase from '@/vue/Components/Install/InstallDatabase.vue';
import InstallSite from '@/vue/Components/Install/InstallSite.vue';
import InstallAccount from '@/vue/Components/Install/InstallAccount.vue';
import InstallRun from '@/vue/Components/Install/InstallRun.vue';
import InstallFinished from '@/vue/Components/Install/InstallFinished.vue';
import { INSTALL_SCREENS } from '@/vue/Composables/Install/useInstallation';
import { useInstallContext } from '@/vue/Composables/Install/useInstallContext';
import { useStepLabels } from '@/vue/Composables/Install/useStepLabels';

const { bootstrap, locale, t, labels, installation } = useInstallContext();
provideUiLabels(labels);

const { screen, failure } = installation;
const stepLabels = useStepLabels();
const step = computed(() => INSTALL_SCREENS.indexOf(screen.value) + 1);
const languages = Object.entries(bootstrap.languages).map(([value, { name }]) => ({ value, label: name }));
const component = computed(
  () =>
    ({
      checks: InstallChecks,
      database: InstallDatabase,
      site: InstallSite,
      account: InstallAccount,
      install: InstallRun,
      finished: InstallFinished,
    })[screen.value]
);

watchEffect(() => {
  document.title = `${stepLabels.value[screen.value]} – ${t('installation.checks.title')}`;
});
onMounted(() => void installation.load());
</script>

<template>
  <div class="min-h-screen bg-bg text-fg min-[901px]:grid min-[901px]:grid-cols-[minmax(340px,5fr)_8fr]">
    <aside
      class="sticky top-0 flex h-screen flex-col overflow-y-auto border-r border-line bg-canvas px-9 py-7 max-[900px]:hidden"
    >
      <p class="m-0 flex items-center gap-2.5 text-[15px] font-bold">
        <BrandLogo class="size-7" />
        Nathéo
        <span class="font-semibold text-fg-subtle">{{ t('installation.layout.title') }}</span>
      </p>
      <InstallPlan />
    </aside>

    <div
      class="flex min-h-screen min-w-0 flex-col px-[clamp(24px,6vw,88px)] pt-5 pb-10 max-[900px]:px-5 max-[900px]:pt-3.5"
    >
      <header class="flex items-center justify-end gap-2">
        <div class="mr-auto hidden min-w-0 items-center gap-2.5 text-sm leading-tight max-[900px]:flex">
          <InstallProgressLogo class="size-[34px] shrink-0" />
          <div>
            <b class="block">{{ stepLabels[screen] }}</b>
            <span class="text-fg-subtle">
              {{ t('installation.layout.step_count', { step, total: INSTALL_SCREENS.length }) }}
            </span>
          </div>
        </div>
        <div class="w-[124px] shrink-0">
          <UiSelect v-model="locale" :options="languages" :aria-label="t('installation.layout.language')" />
        </div>
        <AdminAppearanceMenu />
      </header>

      <main class="mx-auto w-full max-w-[620px] pt-[clamp(28px,9vh,96px)] pb-9 max-[900px]:py-7">
        <component :is="component">
          <UiAlert v-if="failure" variant="danger" class="mb-6">{{ failure }}</UiAlert>
        </component>
      </main>
    </div>
  </div>
</template>
