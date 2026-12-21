<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Barre d'actions de l'éditeur de page, collée en bas : retour, état de la sauvegarde automatique, menu « Plus »
 * (actions secondaires et suppression), aperçu et actions principales
 */
import { UiButton } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import PageActionButton from '@admin/Modules/Page/PageActionButton.vue';
import PageAutosaveStatus from '@admin/Modules/Page/PageAutosaveStatus.vue';
import PageMoreMenu from '@admin/Modules/Page/PageMoreMenu.vue';
import type { PageActions } from '@/vue/Composables/Admin/Page/usePageActions';

defineProps<{ actions: PageActions; formId: string }>();

const { t } = useAdminContext();
</script>

<template>
  <div
    class="sticky bottom-4 z-20 flex flex-wrap items-center gap-2.5 rounded-lg bg-raised py-2.5 pr-3 pl-3 shadow-overlay"
  >
    <UiButton size="sm" icon="chevron-left" @click="actions.back()">{{ t('page.actions.back') }}</UiButton>
    <PageAutosaveStatus
      v-if="actions.showsAutosave.value"
      :text="actions.autosaveText.value"
      :tone="actions.autosaveTone.value"
    />
    <div class="ml-auto flex flex-wrap items-center gap-2">
      <PageMoreMenu :actions="actions" placement="top-end" />
      <PageActionButton v-if="actions.preview.value" :action="actions.preview.value" :form-id="formId" />
      <PageActionButton v-for="action in actions.main.value" :key="action.id" :action="action" :form-id="formId" />
    </div>
  </div>
</template>
