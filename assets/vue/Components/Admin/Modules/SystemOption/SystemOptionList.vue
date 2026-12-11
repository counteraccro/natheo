<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options de la catégorie ouverte : récapitulatif des erreurs, un champ par option, conflit sous son champ
 */
import { UiErrorSummary, UiForm } from '@ui';
import OptionField from '@admin/Option/OptionField.vue';
import SystemOptionConflict from '@admin/Modules/SystemOption/SystemOptionConflict.vue';
import SystemOptionConsentReset from '@admin/Modules/SystemOption/SystemOptionConsentReset.vue';
import { CONSENT_RESET_OPTION, type SystemOptions } from '@/vue/Composables/Admin/Option/useSystemOptions';

defineProps<{ state: SystemOptions }>();
</script>

<template>
  <UiForm :errors="state.errors" @submit="state.save()">
    <UiErrorSummary />
    <div class="flex flex-col">
      <div
        v-for="option in state.options.value"
        :key="option.id"
        class="flex flex-col gap-2.5 border-t border-line py-[18px] first:border-t-0 first:pt-0 last:pb-0"
      >
        <SystemOptionConsentReset
          v-if="option.id === CONSENT_RESET_OPTION"
          :option="option"
          :disabled="state.saving.value"
          @reset="state.resetConsent()"
        />
        <OptionField
          v-else
          :option="option"
          :model-value="state.draft.value[option.id] ?? ''"
          :disabled="state.saving.value && state.isImmediate(option)"
          :saved="state.saved.value === option.id"
          @update:model-value="state.update(option, $event)"
        />
        <SystemOptionConflict
          v-if="state.conflict.value?.id === option.id"
          :option="state.conflict.value"
          :disabled="state.saving.value"
          @keep="state.keepMine()"
          @take="state.takeTheirs()"
        />
      </div>
    </div>
  </UiForm>
</template>
