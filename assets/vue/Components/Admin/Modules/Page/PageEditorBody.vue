<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Corps de l'éditeur de page, commun aux dispositions des thèmes : erreur de chargement, bandeaux, langue commune aux
 * onglets traduits, onglets Informations, Contenu, Référencement, Tags, Menus, Commentaires et Historique (ceux d'un
 * module masqué n'apparaissent pas)
 */
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import { UiAlert, UiButton, UiErrorSummary, UiForm, UiSegmentedControl, UiSkeleton, UiTabs } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useCan } from '@/vue/Composables/Admin/useCan';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import { usePageEditor } from '@/vue/Composables/Admin/Page/usePageEditor';
import PageCommentsTab from '@admin/Modules/Page/PageCommentsTab.vue';
import PageContentTab from '@admin/Modules/Page/PageContentTab.vue';
import PageErrorNavigator from '@admin/Modules/Page/PageErrorNavigator.vue';
import PageHistoryTab from '@admin/Modules/Page/PageHistoryTab.vue';
import PageInfoTab from '@admin/Modules/Page/PageInfoTab.vue';
import PageMenusTab from '@admin/Modules/Page/PageMenusTab.vue';
import PageNotes from '@admin/Modules/Page/PageNotes.vue';
import PageSeoTab from '@admin/Modules/Page/PageSeoTab.vue';
import PageTagsTab from '@admin/Modules/Page/PageTagsTab.vue';
import type { TabItem } from '@/ts/Admin/Ui/Display/UiTabs.type';
import type { SegmentedOption } from '@/ts/Admin/Ui/Form/UiSegmentedControl.type';

defineProps<{ formId: string }>();
const emit = defineEmits<{ submit: [] }>();

const { t, bootstrap } = useAdminContext();
const { canOperation } = useCan();
const router = useRouter();
const { editor, locale, tab } = usePageEditor();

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
</script>

<template>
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

  <UiForm v-else :id="formId" :errors="editor.errors" @submit="emit('submit')">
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
  </UiForm>
</template>
