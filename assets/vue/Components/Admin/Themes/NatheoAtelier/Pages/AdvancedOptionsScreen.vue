<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rendu Natheo-Atelier des options avancées : une colonne de sections, comme un formulaire
 */
import AdvancedEnvironment from '@admin/Modules/AdvancedOption/AdvancedEnvironment.vue';
import AdvancedResets from '@admin/Modules/AdvancedOption/AdvancedResets.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useAdvancedOptions } from '@/vue/Composables/Admin/AdvancedOption/useAdvancedOptions';
import { usePageTitle } from '@/vue/Composables/Admin/usePageTitle';

const { t } = useAdminContext();
const options = useAdvancedOptions();

usePageTitle(() => ({ title: t('advanced_options.screen.title'), icon: 'sliders' }));
</script>

<template>
  <div class="mx-auto w-full max-w-[760px]">
    <h1 class="m-0 text-[22px] leading-tight font-[650] tracking-[-0.01em]">
      {{ t('advanced_options.screen.title') }}
    </h1>
    <p class="m-0 mt-1.5 text-fg-muted">
      {{ t('advanced_options.screen.description') }}
      <template v-if="options.state.value">
        {{ t('advanced_options.facts.summary', { name: options.state.value.databaseName }) }}
      </template>
    </p>
    <section class="mt-7 border-t border-line pt-5" aria-labelledby="atelier-env-title">
      <h2 id="atelier-env-title" class="m-0 text-[16px] font-[650]">{{ t('advanced_options.environment.title') }}</h2>
      <p class="m-0 mt-0.5 mb-4 text-[13.5px] text-fg-muted">{{ t('advanced_options.environment.description') }}</p>
      <AdvancedEnvironment :options="options" />
    </section>
    <section class="mt-7 border-t-2 border-danger pt-5" aria-labelledby="atelier-danger-title">
      <h2 id="atelier-danger-title" class="m-0 text-[16px] font-[650] text-danger">
        {{ t('advanced_options.resets.title') }}
      </h2>
      <p class="m-0 mt-0.5 mb-4 text-[13.5px] text-fg-muted">{{ t('advanced_options.resets.description') }}</p>
      <AdvancedResets :options="options" />
    </section>
  </div>
</template>
