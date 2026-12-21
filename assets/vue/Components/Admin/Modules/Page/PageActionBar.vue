<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Barre d'actions de l'éditeur de page, collée en bas : retour, état de la sauvegarde automatique, menu « Plus »
 * (actions secondaires et suppression), aperçu et actions principales
 */
import { computed } from 'vue';
import { UiButton, UiDropdown, UiDropdownItem, UiDropdownSeparator } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import PageActionButton from '@admin/Modules/Page/PageActionButton.vue';
import PageAutosaveStatus from '@admin/Modules/Page/PageAutosaveStatus.vue';
import type { PageActions } from '@/vue/Composables/Admin/Page/usePageActions';

const props = defineProps<{ actions: PageActions; formId: string }>();

const { t } = useAdminContext();
const hasMore = computed(() => props.actions.secondary.value.length > 0 || props.actions.remove.value !== null);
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
      <UiDropdown v-if="hasMore" :label="t('page.actions.more')" icon="dots" size="sm" placement="top-end">
        <UiDropdownItem
          v-for="action in actions.secondary.value"
          :key="action.id"
          :icon="action.icon"
          :href="action.href"
          :target="action.href ? '_blank' : undefined"
          @select="action.run?.()"
        >
          {{ action.label }}
        </UiDropdownItem>
        <template v-if="actions.remove.value">
          <UiDropdownSeparator v-if="actions.secondary.value.length" />
          <UiDropdownItem icon="trash" danger @select="actions.remove.value.run?.()">
            {{ actions.remove.value.label }}
          </UiDropdownItem>
        </template>
      </UiDropdown>
      <PageActionButton v-if="actions.preview.value" :action="actions.preview.value" :form-id="formId" />
      <PageActionButton v-for="action in actions.main.value" :key="action.id" :action="action" :form-id="formId" />
    </div>
  </div>
</template>
