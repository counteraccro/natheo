/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écran d'édition d'une page, commun aux dispositions des thèmes : éditeur fourni aux parties de l'écran, chargement,
 * enregistrement, titre (déclaré aussi à l'application), description, actions et informations de la page
 */
import { computed, onBeforeUnmount, provide, ref, useId, watch, type ComputedRef } from 'vue';
import { useRouter } from 'vue-router';
import { notify } from '@/vue/Composables/Global/toast';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { usePageTitle } from '@/vue/Composables/Admin/usePageTitle';
import { formatDateTime, formatRelative } from '@/vue/Composables/Admin/Screen/screenFormat';
import { pageCategoryLabel } from '@/vue/Composables/Admin/Page/pageStates';
import {
  createPageEditor,
  PAGE_EDITOR,
  type PageEditor,
  type PageEditorContext,
} from '@/vue/Composables/Admin/Page/usePageEditor';
import { usePageActions, type PageActions } from '@/vue/Composables/Admin/Page/usePageActions';
import type { FormMetaItem } from '@/vue/Composables/Admin/Screen/useFormMeta';

export interface PageEditorScreen {
  editor: PageEditor;
  context: PageEditorContext;
  /** Identifiant du formulaire, visé par les boutons d'envoi placés hors de lui */
  formId: string;
  title: ComputedRef<string>;
  description: ComputedRef<string>;
  actions: PageActions;
  /** Auteur, dates, lectures et commentaires d'une page enregistrée */
  meta: ComputedRef<FormMetaItem[]>;
  submit: () => Promise<void>;
}

/**
 * Crée l'éditeur de l'écran et le fournit à ses parties
 * @param id identifiant de la page, null pour une création
 */
export function usePageEditorScreen(id: () => number | null): PageEditorScreen {
  const { t, bootstrap, api } = useAdminContext();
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
  const context: PageEditorContext = { editor, locale, localeIndex, tab: ref('info'), slot: ref(1) };
  provide(PAGE_EDITOR, context);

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

  usePageTitle(() => ({ title: title.value, icon: 'file' }));

  const meta = computed<FormMetaItem[]>(() => {
    const page = editor.page.value;
    if (page === null) return [];
    const date = (name: string, label: string, iso: string | null): FormMetaItem => ({
      name,
      label,
      value: formatRelative(iso, bootstrap.locale) || '—',
      title: iso ? formatDateTime(iso, bootstrap.locale) : undefined,
    });
    return [
      {
        name: 'author',
        label: t('admin_app.screen.meta_author'),
        value: page.author?.login ?? t('admin_app.screen.author_deleted'),
      },
      date('createdAt', t('admin_app.screen.meta_created_at'), page.createdAt),
      date('updatedAt', t('admin_app.screen.meta_updated_at'), page.updatedAt),
      { name: 'readCount', label: t('page.meta.read_count'), value: page.readCount.toLocaleString(bootstrap.locale) },
      {
        name: 'commentCount',
        label: t('page.meta.comment_count'),
        value: page.commentCount.toLocaleString(bootstrap.locale),
      },
    ];
  });

  const load = async (value: number | null): Promise<void> => {
    await editor.load(value);
    context.slot.value = editor.form.value?.blocks[0]?.slot ?? 1;
  };
  watch(
    id,
    (value) => {
      if (value !== editor.id.value || editor.form.value === null) void load(value);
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

  return {
    editor,
    context,
    formId,
    title,
    description,
    actions: usePageActions(context),
    meta,
    submit,
  };
}
