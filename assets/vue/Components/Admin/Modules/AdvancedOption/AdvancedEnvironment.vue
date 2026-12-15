<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Environnement courant, ses effets et le bouton qui bascule vers l'autre
 */
import { computed } from 'vue';
import { UiAlert, UiBadge, UiButton, UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdvancedOptions } from '@/vue/Composables/Admin/AdvancedOption/useAdvancedOptions';

const props = defineProps<{ options: AdvancedOptions }>();

const { t } = useAdminContext();
const state = computed(() => props.options.state.value);
const dev = computed(() => state.value?.environment === 'dev');
</script>

<template>
  <div v-if="state" class="flex flex-col gap-4">
    <p class="m-0 flex flex-wrap items-center gap-2">
      <span class="text-fg-muted">{{ t('advanced_options.environment.current') }}</span>
      <UiBadge :tone="dev ? 'warning' : 'success'">
        {{ dev ? t('advanced_options.environment.dev') : t('advanced_options.environment.prod') }}
      </UiBadge>
      <UiBadge v-if="state.debug" :dot="false">{{ t('advanced_options.environment.debug') }}</UiBadge>
    </p>
    <ul class="m-0 flex list-disc flex-col gap-1 pl-5 text-[14px] text-fg-muted">
      <template v-if="dev">
        <li>{{ t('advanced_options.environment.dev_errors') }}</li>
        <li>{{ t('advanced_options.environment.dev_logs') }}</li>
      </template>
      <template v-else>
        <li>{{ t('advanced_options.environment.prod_cache') }}</li>
        <li>{{ t('advanced_options.environment.prod_errors') }}</li>
        <li>{{ t('advanced_options.environment.prod_logs') }}</li>
      </template>
    </ul>
    <UiAlert v-if="dev" variant="warning">{{ t('advanced_options.environment.dev_warning') }}</UiAlert>
    <div v-if="options.canAct">
      <UiButton
        :variant="dev ? 'primary' : 'secondary'"
        icon="refresh"
        :disabled="!state.environmentEditable"
        :loading="options.running.value === 'switch_environment'"
        :aria-describedby="state.environmentEditable ? undefined : 'advanced-env-locked'"
        @click="options.switchEnvironment()"
      >
        {{ dev ? t('advanced_options.environment.to_prod') : t('advanced_options.environment.to_dev') }}
      </UiButton>
      <p
        v-if="!state.environmentEditable"
        id="advanced-env-locked"
        class="m-0 mt-2 flex items-center gap-1.5 text-[13px] text-fg-muted"
      >
        <UiIcon name="lock" class="size-4" />{{ t('advanced_options.environment.locked') }}
      </p>
    </div>
  </div>
</template>
