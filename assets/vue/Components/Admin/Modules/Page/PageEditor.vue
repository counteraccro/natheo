<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Éditeur d'une page, le même dans chaque thème : en-tête avec le parcours de publication, bandeaux, langue commune
 * aux onglets traduits, onglets Informations, Contenu, Référencement, Tags, Menus, Commentaires et Historique (ceux
 * d'un module masqué n'apparaissent pas), barre d'actions selon l'état de la page
 */
import { computed, onBeforeUnmount, provide, ref, useId, watch } from 'vue';
import { useRouter } from 'vue-router';
import {
  AdminPageHeader,
  UiAlert,
  UiButton,
  UiErrorSummary,
  UiForm,
  UiSegmentedControl,
  UiSkeleton,
  UiTabs,
} from '@ui';
import { notify } from '@/vue/Composables/Global/toast';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useCan } from '@/vue/Composables/Admin/useCan';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import { pageCategoryLabel } from '@/vue/Composables/Admin/Page/pageStates';
import { createPageEditor, PAGE_EDITOR } from '@/vue/Composables/Admin/Page/usePageEditor';
import { usePageActions } from '@/vue/Composables/Admin/Page/usePageActions';
import PageActionBar from '@admin/Modules/Page/PageActionBar.vue';
import PageCommentsTab from '@admin/Modules/Page/PageCommentsTab.vue';
import PageContentTab from '@admin/Modules/Page/PageContentTab.vue';
import PageErrorNavigator from '@admin/Modules/Page/PageErrorNavigator.vue';
import PageHistoryTab from '@admin/Modules/Page/PageHistoryTab.vue';
import PageInfoTab from '@admin/Modules/Page/PageInfoTab.vue';
import PageMenusTab from '@admin/Modules/Page/PageMenusTab.vue';
import PageNotes from '@admin/Modules/Page/PageNotes.vue';
import PageRefuseDialog from '@admin/Modules/Page/PageRefuseDialog.vue';
import PagePublicationRail from '@admin/Modules/Page/PagePublicationRail.vue';
import PageSeoTab from '@admin/Modules/Page/PageSeoTab.vue';
import PageTagsTab from '@admin/Modules/Page/PageTagsTab.vue';
import type { TabItem } from '@/ts/Admin/Ui/Display/UiTabs.type';
import type { SegmentedOption } from '@/ts/Admin/Ui/Form/UiSegmentedControl.type';

const props = defineProps<{ id: number | null }>();

const { t, bootstrap, api } = useAdminContext();
const { canOperation } = useCan();
const router = useRouter();
const formId = useId();

const editor = createPageEditor({
  api,
  t,
  apiPrefix: bootstrap.api.prefix,
  locales: bootstrap.locales,
  openComment: bootstrap.options.openComment,
  commentWaitValidation: bootstrap.options.commentWaitValidation,
});
const locale = ref(bootstrap.locales.includes(bootstrap.locale) ? bootstrap.locale : bootstrap.locales[0]);
const localeIndex = computed(() => Math.max(0, bootstrap.locales.indexOf(locale.value)));
const tab = ref('info');
const slot = ref(1);
const context = { editor, locale, localeIndex, tab, slot };
provide(PAGE_EDITOR, context);
const actions = usePageActions(context);

/** Onglets d'un autre module, masqués sans sa liste */
const tabs = computed<TabItem[]>(() => {
  const errors = editor.errors.all.value;
  const has = (test: (path: string) => boolean): boolean => Object.keys(errors).some(test);
  return [
    {
      id: 'info',
      label: t('page.tabs.info'),
      icon: 'info',
      invalid: has(
        (path) => /^translations\[\d+\]\.(title|slug|locale)/.test(path) || ['category', 'headerImage'].includes(path)
      ),
    },
    {
      id: 'content',
      label: t('page.tabs.content'),
      icon: 'layout',
      invalid: has((path) => path === 'render' || path.startsWith('blocks')),
    },
    { id: 'seo', label: t('page.tabs.seo'), icon: 'search', invalid: has((path) => path.includes('.metas.')) },
    ...(canOperation('admin_tag_get_collection')
      ? [
          {
            id: 'tags',
            label: t('page.tabs.tags'),
            icon: 'tag' as const,
            invalid: has((path) => path.startsWith('tags')),
          },
        ]
      : []),
    ...(canOperation('admin_menu_get_collection')
      ? [
          {
            id: 'menus',
            label: t('page.tabs.menus'),
            icon: 'bars' as const,
            invalid: has((path) => path.startsWith('menus')),
          },
        ]
      : []),
    {
      id: 'comments',
      label: t('page.tabs.comments'),
      icon: 'message',
      invalid: has((path) => path.startsWith('comments')),
    },
    { id: 'history', label: t('page.tabs.history'), icon: 'clock' },
  ];
});
const translated = computed(() => ['info', 'content', 'seo'].includes(tab.value));
const locales = computed<SegmentedOption[]>(() =>
  bootstrap.locales.map((code, index) => ({
    value: code,
    label: localeName(code, bootstrap.locale),
    icon: Object.keys(editor.errors.all.value).some(
      (path) =>
        path.startsWith(`translations[${index}]`) || new RegExp(`\\.content\\.translations\\[${index}\\]`).test(path)
    )
      ? 'exclamation-circle'
      : undefined,
  }))
);

const title = computed(() => {
  if (editor.id.value === null) return t('page.editor.title_new');
  const current = editor.form.value?.translations[localeIndex.value]?.title || editor.page.value?.title || '';
  return editor.readOnly.value
    ? t('page.editor.title_view', { id: editor.id.value, title: current })
    : t('page.editor.title_edit', { id: editor.id.value, title: current });
});
const description = computed(() => {
  const page = editor.page.value;
  if (page === null) return t('page.editor.description_new');
  return t('page.editor.description', {
    category: t(pageCategoryLabel(page.category)),
    login: page.author?.login ?? t('page.editor.author_deleted_inline'),
  });
});

const load = async (id: number | null): Promise<void> => {
  await editor.load(id);
  slot.value = editor.form.value?.blocks[0]?.slot ?? 1;
};
watch(
  () => props.id,
  (id) => {
    if (id !== editor.id.value || editor.form.value === null) void load(id);
  },
  { immediate: true }
);
onBeforeUnmount(() => editor.dispose());

const submit = async (): Promise<void> => {
  const creating = editor.id.value === null;
  if (!(await editor.save())) return;
  const live = editor.page.value?.status === 'publish';
  const label = editor.page.value?.title ?? '';
  let message = t('page.notify.saved', { label });
  if (creating) message = t('page.notify.created', { label });
  else if (live) message = t('page.notify.draft_saved', { label });
  notify('success', message);
  if (creating) {
    await router.replace({
      name: 'page_edit',
      params: { id: String(editor.id.value) },
      query: router.currentRoute.value.query,
    });
  }
};
</script>

<template>
  <div class="flex flex-col gap-5">
    <AdminPageHeader :title="title" :description="description" icon="file">
      <template v-if="editor.page.value" #actions>
        <PagePublicationRail :page="editor.page.value" />
      </template>
    </AdminPageHeader>

    <UiAlert v-if="editor.error.value" variant="danger" :title="editor.error.value.title">
      {{ editor.error.value.detail ?? t('page.editor.load_error') }}
      <template #action>
        <UiButton size="sm" icon="chevron-left" @click="router.push({ name: 'page_index' })">
          {{ t('page.actions.back') }}
        </UiButton>
      </template>
    </UiAlert>

    <div v-else-if="editor.loading.value || !editor.form.value" class="flex flex-col gap-4">
      <UiSkeleton :lines="2" />
      <UiSkeleton :lines="6" />
    </div>

    <UiForm v-else :id="formId" :errors="editor.errors" @submit="submit">
      <PageErrorNavigator />
      <PageNotes />
      <UiErrorSummary />

      <UiTabs v-model="tab" :tabs="tabs" :label="t('page.tabs.label')">
        <template v-if="translated && bootstrap.locales.length > 1" #end>
          <span class="text-sm text-fg-muted">{{ t('page.editor.locale') }}</span>
          <UiSegmentedControl v-model="locale" :options="locales" :label="t('page.editor.locale')" />
        </template>
        <template v-for="item in tabs" :key="item.id" #[item.id]>
          <section class="rounded-lg border border-line bg-bg p-5 shadow-panel">
            <PageInfoTab v-if="item.id === 'info'" />
            <PageContentTab v-else-if="item.id === 'content'" />
            <PageSeoTab v-else-if="item.id === 'seo'" />
            <PageTagsTab v-else-if="item.id === 'tags'" />
            <PageMenusTab v-else-if="item.id === 'menus'" />
            <PageCommentsTab v-else-if="item.id === 'comments'" />
            <PageHistoryTab v-else-if="item.id === 'history'" />
          </section>
        </template>
      </UiTabs>

      <PageActionBar :actions="actions" :form-id="formId" />
      <PageRefuseDialog v-model:open="actions.refusing.value" :busy="actions.busy.value" @refuse="actions.refuse" />
    </UiForm>
  </div>
</template>
