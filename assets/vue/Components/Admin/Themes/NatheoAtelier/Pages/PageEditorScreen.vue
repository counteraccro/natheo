<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Rendu Natheo-Atelier de l'éditeur d'une page, dans le volet à côté de la liste : en-tête avec le parcours de
 * publication et l'état de la sauvegarde sous la description, actions à droite, corps de l'éditeur, informations de la
 * page en bas
 */
import PageActionButton from '@admin/Modules/Page/PageActionButton.vue';
import PageAutosaveStatus from '@admin/Modules/Page/PageAutosaveStatus.vue';
import PageEditorBody from '@admin/Modules/Page/PageEditorBody.vue';
import PageMoreMenu from '@admin/Modules/Page/PageMoreMenu.vue';
import PagePublicationRail from '@admin/Modules/Page/PagePublicationRail.vue';
import PageRefuseDialog from '@admin/Modules/Page/PageRefuseDialog.vue';
import ScreenMetaList from '@admin/Themes/NatheoAtelier/Screens/ScreenMetaList.vue';
import ScreenPane from '@admin/Themes/NatheoAtelier/Screens/ScreenPane.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { usePageEditorScreen } from '@/vue/Composables/Admin/Page/usePageEditorScreen';

const props = defineProps<{ id: number | null }>();

const { t } = useAdminContext();
const { editor, formId, ready, title, description, actions, meta, submit } = usePageEditorScreen(() => props.id);
</script>

<template>
  <ScreenPane back="page_index" :back-label="t('page.actions.back')">
    <div class="flex flex-wrap items-start gap-4 pb-5">
      <div class="min-w-0 flex-1 basis-[280px]">
        <h1 class="m-0 text-[22px] leading-tight font-[650] tracking-[-0.01em]">{{ title }}</h1>
        <p class="m-0 mt-1.5 max-w-[60ch] text-fg-muted">{{ description }}</p>
        <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2">
          <PagePublicationRail v-if="editor.page.value" :page="editor.page.value" />
          <PageAutosaveStatus
            v-if="ready && actions.showsAutosave.value"
            :text="actions.autosaveText.value"
            :tone="actions.autosaveTone.value"
          />
        </div>
      </div>
      <div v-if="ready" class="flex flex-wrap items-center gap-2">
        <PageMoreMenu :actions="actions" placement="bottom-end" />
        <PageActionButton v-if="actions.preview.value" :action="actions.preview.value" :form-id="formId" />
        <PageActionButton v-for="action in actions.main.value" :key="action.id" :action="action" :form-id="formId" />
      </div>
    </div>

    <PageEditorBody :form-id="formId" @submit="submit" />

    <ScreenMetaList v-if="ready && meta.length" :meta="meta" class="mt-6" />

    <PageRefuseDialog v-model:open="actions.refusing.value" :busy="actions.busy.value" @refuse="actions.refuse" />
  </ScreenPane>
</template>
