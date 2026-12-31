/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Édition de la page affichée : formulaire de l'éditeur de pages, aperçu relu après chaque sauvegarde et départ
 * confirmé tant que des modifications ne sont pas enregistrées
 */
import { computed, onBeforeUnmount, ref, shallowRef, watch } from 'vue';
import { createPageEditor } from '@/vue/Composables/Admin/Page/usePageEditor';
import { createSiteEditorContext } from '@/vue/Composables/Front/Edit/siteEditorContext';
import { useFrontContext } from '@/vue/Composables/Front/useFrontContext';
import { dismissNotification, notificationState } from '@/vue/Composables/Global/toast';
import type { AdminPageTextBlock } from '@/ts/Admin/Api/AdminPage.type';
import type { AdminPagePreview, PageEditing } from '@/ts/Front/PageEditing.type';

/**
 * Démarre l'édition, lue ensuite par usePageEditing() ; appelé une fois dans le setup d'un composant du thème chargé
 * à la demande, seulement quand datas.edit est renseigné
 */
export function startPageEditing(): PageEditing {
  const front = useFrontContext();
  const { edit, locales } = front.datas;
  if (edit === null) {
    throw new Error('startPageEditing() appelé hors du mode édition');
  }
  const { context, load } = createSiteEditorContext(front);
  const editor = createPageEditor({
    api: front.api,
    t: context.t,
    apiPrefix: front.urls.api,
    locales,
    openComment: false,
    commentWaitValidation: false,
    keepMenus: true,
  });
  const ready = ref(false);
  const error = shallowRef<unknown>(null);
  const locale = ref(front.datas.locale);
  const refreshing = ref(false);
  const previewError = shallowRef<unknown>(null);

  const translation = computed(() => editor.form.value?.translations.find((item) => item.locale === locale.value));
  const blockAt = (slot: number) => editor.form.value?.blocks.find((block) => block.slot === slot);
  const textTranslationAt = (slot: number) => {
    const block = blockAt(slot);
    if (block?.type !== 'text') return undefined;
    return (block.content as AdminPageTextBlock).translations.find((item) => item.locale === locale.value);
  };

  // Seul le dernier aperçu demandé est montré
  let request = 0;
  const refreshPreview = async (): Promise<void> => {
    const current = ++request;
    const revision = editor.autosavedRevision.value;
    refreshing.value = true;
    try {
      const preview = await front.api.get<AdminPagePreview>(`/admin/page_previews/${edit.page}`, {
        locale: locale.value,
        ...(revision === null ? {} : { revision }),
      });
      if (current !== request) return;
      previewError.value = null;
      front.preview.value = { page: preview.page, contents: preview.contents };
    } catch (caught) {
      if (current === request) previewError.value = caught;
    } finally {
      if (current === request) refreshing.value = false;
    }
  };

  // Version montrée : page et brouillon sont remplacés à chaque enregistrement
  const version = () => [editor.autosavedRevision.value, editor.page.value, editor.draft.value, locale.value];
  let shown = version();
  watch([version, editor.busy, editor.loading], () => {
    const next = version();
    if (!ready.value || editor.busy.value || editor.loading.value) return;
    if (next.every((value, index) => value === shown[index])) return;
    shown = next;
    void refreshPreview();
  });

  const onBeforeUnload = (event: BeforeUnloadEvent): void => {
    if (editor.dirty.value) event.preventDefault();
  };
  window.addEventListener('beforeunload', onBeforeUnload);
  onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', onBeforeUnload);
    editor.dispose();
    front.editing.value = null;
  });

  Promise.all([load(), editor.load(edit.page)])
    .then(() => {
      // Le premier aperçu est servi avec la page
      shown = version();
      ready.value = editor.error.value === null;
    })
    .catch((caught: unknown) => (error.value = caught));

  const editing: PageEditing = {
    editor,
    ready,
    error,
    t: context.t,
    locale,
    locales,
    defaultLocale: edit.defaultLocale,
    title: computed({
      get: () => translation.value?.title ?? '',
      set: (title) => {
        if (translation.value) translation.value.title = title;
      },
    }),
    headerImage: computed({
      get: () => editor.form.value?.headerImage ?? '',
      set: (url) => {
        if (editor.form.value) editor.form.value.headerImage = url === '' ? null : url;
      },
    }),
    blockAt,
    textAt: (slot) => textTranslationAt(slot)?.text ?? '',
    setTextAt: (slot, text) => {
      const item = textTranslationAt(slot);
      if (item) item.text = text;
    },
    refreshing,
    previewError,
    refreshPreview,
    notifications: computed(() => notificationState.items),
    dismiss: dismissNotification,
    leaveUrl: window.location.pathname,
    context,
  };
  front.editing.value = editing;
  return editing;
}
