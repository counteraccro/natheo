<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options avancées : environnement, zone de danger et état de l'installation
 */
import { AdminPageHeader, UiIcon } from '@ui';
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
  <AdminPageHeader
    :title="t('advanced_options.screen.title')"
    :description="t('advanced_options.screen.description')"
    icon="sliders"
  />
  <div class="grid grid-cols-[minmax(0,1fr)_300px] items-start gap-5 max-[1100px]:grid-cols-1">
    <div class="flex min-w-0 flex-col gap-5">
      <section class="rounded-lg border border-line bg-bg shadow-panel" aria-labelledby="advanced-env-title">
        <header class="flex items-start gap-3 border-b border-line px-5 py-4">
          <UiIcon name="sliders" class="mt-0.5 size-5 text-fg-muted" />
          <div>
            <h2 id="advanced-env-title" class="m-0 text-[16px] font-[650]">
              {{ t('advanced_options.environment.title') }}
            </h2>
            <p class="m-0 mt-0.5 text-[13.5px] text-fg-muted">{{ t('advanced_options.environment.description') }}</p>
          </div>
        </header>
        <div class="p-5"><AdvancedEnvironment :options="options" /></div>
      </section>
      <section class="rounded-lg border border-danger bg-bg shadow-panel" aria-labelledby="advanced-danger-title">
        <header class="flex items-start gap-3 border-b border-line px-5 py-4">
          <UiIcon name="exclamation-triangle" class="mt-0.5 size-5 text-danger" />
          <div>
            <h2 id="advanced-danger-title" class="m-0 text-[16px] font-[650]">
              {{ t('advanced_options.resets.title') }}
            </h2>
            <p class="m-0 mt-0.5 text-[13.5px] text-fg-muted">{{ t('advanced_options.resets.description') }}</p>
          </div>
        </header>
        <div class="p-5"><AdvancedResets :options="options" /></div>
      </section>
    </div>
    <aside
      v-if="options.state.value"
      class="rounded-lg border border-line bg-bg p-5 shadow-panel"
      :aria-label="t('advanced_options.facts.title')"
    >
      <dl class="m-0 flex flex-col gap-3 text-[13.5px]">
        <div>
          <dt class="text-fg-muted">{{ t('advanced_options.facts.database') }}</dt>
          <dd class="m-0 font-mono">{{ options.state.value.databaseName }}</dd>
        </div>
        <div>
          <dt class="text-fg-muted">{{ t('advanced_options.facts.environment') }}</dt>
          <dd class="m-0 font-mono">{{ options.state.value.environment }}</dd>
        </div>
        <div>
          <dt class="text-fg-muted">{{ t('advanced_options.facts.debug') }}</dt>
          <dd class="m-0">
            {{ options.state.value.debug ? t('advanced_options.facts.yes') : t('advanced_options.facts.no') }}
          </dd>
        </div>
      </dl>
    </aside>
  </div>
</template>
