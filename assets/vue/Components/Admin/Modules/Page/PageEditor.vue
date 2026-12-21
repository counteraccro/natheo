<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Éditeur d'une page, disposition par défaut (Natheo-Studio) : en-tête avec le parcours de publication, corps de
 * l'éditeur, barre d'actions selon l'état de la page
 */
import { AdminPageHeader } from '@ui';
import { usePageEditorScreen } from '@/vue/Composables/Admin/Page/usePageEditorScreen';
import PageActionBar from '@admin/Modules/Page/PageActionBar.vue';
import PageEditorBody from '@admin/Modules/Page/PageEditorBody.vue';
import PagePublicationRail from '@admin/Modules/Page/PagePublicationRail.vue';
import PageRefuseDialog from '@admin/Modules/Page/PageRefuseDialog.vue';

const props = defineProps<{ id: number | null }>();

const { editor, formId, title, description, actions, submit } = usePageEditorScreen(() => props.id);
</script>

<template>
  <div class="flex flex-col gap-5">
    <AdminPageHeader :title="title" :description="description" icon="file">
      <template v-if="editor.page.value" #actions>
        <PagePublicationRail :page="editor.page.value" />
      </template>
    </AdminPageHeader>

    <PageEditorBody :form-id="formId" @submit="submit" />
    <PageActionBar
      v-if="!editor.error.value && !editor.loading.value && editor.form.value"
      :actions="actions"
      :form-id="formId"
    />
    <PageRefuseDialog v-model:open="actions.refusing.value" :busy="actions.busy.value" @refuse="actions.refuse" />
  </div>
</template>
