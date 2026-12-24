<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Remises à zéro du site : réinstallation des données de démonstration et suppression de la base
 */
import { computed, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { UiAlert, UiButton, UiIcon } from '@ui';
import AdvancedResetDialog from '@admin/Modules/AdvancedOption/AdvancedResetDialog.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useCan } from '@/vue/Composables/Admin/useCan';
import type {
  AdvancedOptions,
  AdvancedResetLock,
  AdvancedResetName,
} from '@/vue/Composables/Admin/AdvancedOption/useAdvancedOptions';

const props = defineProps<{ options: AdvancedOptions }>();

const { t } = useAdminContext();
const { canOperation } = useCan();
const pending = ref<AdvancedResetName | null>(null);
const resets = computed(() =>
  (['reset_data', 'reset_database'] as const).map((action) => {
    const lock = props.options.resetLock(action);
    return { action, locked: lock !== null, reason: lockReason(lock) };
  })
);
const backups = computed(() => canOperation('admin_database_backup_post'));

/**
 * Texte affiché sous une remise à zéro bloquée, null sans raison à donner
 * @param lock
 */
function lockReason(lock: AdvancedResetLock | null): string | null {
  if (lock === 'debug') return t('advanced_options.resets.debug_only');
  if (lock === 'environment') return t('advanced_options.resets.dev_only');
  if (lock === 'installation') return t('advanced_options.resets.installation_locked');
  return null;
}
</script>

<template>
  <div class="flex flex-col gap-4">
    <UiAlert variant="warning">
      {{ t('advanced_options.resets.warning') }}
      <RouterLink v-if="backups" :to="{ name: 'database_manager_backups' }" class="font-semibold underline">
        {{ t('advanced_options.resets.backup_link') }}
      </RouterLink>
    </UiAlert>
    <div
      v-for="{ action, locked, reason } in resets"
      :key="action"
      class="flex flex-wrap items-center gap-4 border-t border-line pt-4"
    >
      <div class="min-w-0 flex-1 basis-[320px]">
        <h3 class="m-0 text-[15px] font-[650]">
          {{
            action === 'reset_data'
              ? t('advanced_options.reset_data.title')
              : t('advanced_options.reset_database.title')
          }}
        </h3>
        <p class="m-0 mt-1 text-[14px] text-fg-muted">
          {{
            action === 'reset_data' ? t('advanced_options.reset_data.text') : t('advanced_options.reset_database.text')
          }}
        </p>
        <p
          v-if="reason"
          :id="`advanced-${action}-locked`"
          class="m-0 mt-1.5 flex items-center gap-1.5 text-[13px] text-fg-muted"
        >
          <UiIcon name="lock" class="size-4" />{{ reason }}
        </p>
      </div>
      <UiButton
        v-if="options.canAct"
        :variant="action === 'reset_database' ? 'danger' : 'danger-soft'"
        :disabled="locked"
        :aria-describedby="reason ? `advanced-${action}-locked` : undefined"
        @click="pending = action"
      >
        {{
          action === 'reset_data'
            ? t('advanced_options.reset_data.button')
            : t('advanced_options.reset_database.button')
        }}
      </UiButton>
    </div>
    <AdvancedResetDialog :options="options" :action="pending" @close="pending = null" />
  </div>
</template>
