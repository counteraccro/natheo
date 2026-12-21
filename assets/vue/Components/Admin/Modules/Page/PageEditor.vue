<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Éditeur d'une page, disposition par défaut (Natheo-Studio) : en-tête avec le parcours de publication, corps de
 * l'éditeur et colonne d'actions et d'informations à droite sur écran large, barre d'actions en bas en dessous
 */
import { computed } from 'vue';
import { AdminPageHeader } from '@ui';
import { usePageEditorScreen } from '@/vue/Composables/Admin/Page/usePageEditorScreen';
import PageActionBar from '@admin/Modules/Page/PageActionBar.vue';
import PageActionPanel from '@admin/Modules/Page/PageActionPanel.vue';
import PageEditorBody from '@admin/Modules/Page/PageEditorBody.vue';
import PagePublicationRail from '@admin/Modules/Page/PagePublicationRail.vue';
import PageRefuseDialog from '@admin/Modules/Page/PageRefuseDialog.vue';

const props = defineProps<{ id: number | null }>();

const { editor, formId, title, description, actions, meta, submit } = usePageEditorScreen(() => props.id);
const ready = computed(() => !editor.error.value && !editor.loading.value && editor.form.value !== null);
</script>

<template>
  <div class="flex flex-col gap-5">
    <AdminPageHeader :title="title" :description="description" icon="file">
      <template v-if="editor.page.value" #actions>
        <PagePublicationRail :page="editor.page.value" />
      </template>
    </AdminPageHeader>

    <div class="grid grid-cols-[minmax(0,1fr)_320px] items-start gap-5 max-xl:grid-cols-[minmax(0,1fr)]">
      <div class="flex min-w-0 flex-col gap-[18px]">
        <PageEditorBody :form-id="formId" @submit="submit" />
      </div>
      <PageActionPanel v-if="ready" :actions="actions" :form-id="formId" :meta="meta" />
    </div>
    <PageActionBar v-if="ready" :actions="actions" :form-id="formId" class="xl:hidden" />
    <PageRefuseDialog v-model:open="actions.refusing.value" :busy="actions.busy.value" @refuse="actions.refuse" />
  </div>
</template>
