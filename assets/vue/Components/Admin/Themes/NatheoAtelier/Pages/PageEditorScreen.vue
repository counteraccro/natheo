<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rendu Natheo-Atelier de l'éditeur d'une page, dans le volet à côté de la liste : en-tête avec le parcours de
 * publication et l'état de la sauvegarde sous la description, actions à droite, corps de l'éditeur, informations de la
 * page en bas
 */
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { UiIcon } from '@ui';
import PageActionButton from '@admin/Modules/Page/PageActionButton.vue';
import PageAutosaveStatus from '@admin/Modules/Page/PageAutosaveStatus.vue';
import PageEditorBody from '@admin/Modules/Page/PageEditorBody.vue';
import PageMoreMenu from '@admin/Modules/Page/PageMoreMenu.vue';
import PagePublicationRail from '@admin/Modules/Page/PagePublicationRail.vue';
import PageRefuseDialog from '@admin/Modules/Page/PageRefuseDialog.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { usePageEditorScreen } from '@/vue/Composables/Admin/Page/usePageEditorScreen';
import { useScreenGroup } from '@/vue/Composables/Admin/Screen/useScreenGroup';

const props = defineProps<{ id: number | null }>();

const { t } = useAdminContext();
const router = useRouter();
const route = useRoute();
const group = useScreenGroup();
const { editor, formId, title, description, actions, meta, submit } = usePageEditorScreen(() => props.id);
const ready = computed(() => !editor.error.value && !editor.loading.value && editor.form.value !== null);
const backHref = computed(() => router.resolve({ name: 'page_index', query: route.query }).href);
</script>

<template>
  <div class="max-w-[760px] px-10 pt-[26px] pb-10 max-md:p-5">
    <a
      :href="backHref"
      class="mb-3 hidden items-center gap-1.5 font-semibold text-fg-muted no-underline max-[860px]:inline-flex"
    >
      <UiIcon name="chevron-left" class="size-4" />
      {{ group ? t(group.descriptor.title) : t('page.actions.back') }}
    </a>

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

    <dl
      v-if="ready && meta.length"
      class="m-0 mt-6 flex flex-wrap gap-x-8 gap-y-2 border-t border-line pt-[18px]"
      :aria-label="t('admin_app.screen.meta_title')"
    >
      <div v-for="item in meta" :key="item.name" class="grid gap-0.5">
        <dt class="text-[12.5px] text-fg-subtle">{{ item.label }}</dt>
        <dd class="m-0 text-[13.5px] font-semibold [overflow-wrap:anywhere]" :title="item.title">{{ item.value }}</dd>
      </div>
    </dl>

    <PageRefuseDialog v-model:open="actions.refusing.value" :busy="actions.busy.value" @refuse="actions.refuse" />
  </div>
</template>
