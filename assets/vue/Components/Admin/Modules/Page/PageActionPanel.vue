<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Colonne de l'éditeur de page sur écran large : état de la sauvegarde automatique, retour à côté de l'action la plus
 * importante, autres actions, suppression à part, puis informations de la page
 */
import { computed } from 'vue';
import { UiButton } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import PageActionButton from '@admin/Modules/Page/PageActionButton.vue';
import PageAutosaveStatus from '@admin/Modules/Page/PageAutosaveStatus.vue';
import ScreenMetaPanel from '@admin/Themes/NatheoStudio/Screens/ScreenMetaPanel.vue';
import type { PageActions } from '@/vue/Composables/Admin/Page/usePageActions';
import type { FormMetaItem } from '@/vue/Composables/Admin/Screen/useFormMeta';

const props = defineProps<{ actions: PageActions; formId: string; meta: FormMetaItem[] }>();

const { t } = useAdminContext();
const first = computed(() => props.actions.main.value[props.actions.main.value.length - 1] ?? null);
/** Actions sous la première, en pleine largeur */
const others = computed(() => [
  ...props.actions.main.value.slice(0, -1),
  ...(props.actions.preview.value ? [props.actions.preview.value] : []),
  ...props.actions.secondary.value,
]);
</script>

<template>
  <aside class="flex flex-col gap-5 xl:sticky xl:top-20" :aria-label="t('page.actions.panel')">
    <section class="rounded-lg border border-line bg-bg shadow-panel max-xl:hidden">
      <header v-if="actions.showsAutosave.value" class="flex items-center gap-3 border-b border-line px-5 py-4">
        <PageAutosaveStatus :text="actions.autosaveText.value" :tone="actions.autosaveTone.value" />
      </header>
      <div class="flex flex-col gap-3 px-5 py-4">
        <div class="flex gap-2">
          <UiButton size="sm" icon="chevron-left" class="flex-1" @click="actions.back()">
            {{ t('page.actions.back') }}
          </UiButton>
          <PageActionButton v-if="first" :action="first" :form-id="formId" class="flex-1" />
        </div>
        <PageActionButton v-for="action in others" :key="action.id" :action="action" :form-id="formId" class="w-full" />
        <template v-if="actions.remove.value">
          <hr class="m-0 border-0 border-t border-line" />
          <PageActionButton :action="actions.remove.value" :form-id="formId" class="w-full" />
        </template>
      </div>
    </section>

    <ScreenMetaPanel v-if="meta.length" :meta="meta" />
  </aside>
</template>
