<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fenêtre du lien de Natheo-Editor : page du site (P#id), adresse autorisée ou document de la médiathèque, texte,
 * lien existant modifié ou retiré
 */
import { defineAsyncComponent, inject, ref, useId } from 'vue';
import {
  UiBadge,
  UiButton,
  UiCombobox,
  UiDialog,
  UiField,
  UiIcon,
  UiInput,
  type BadgeTone,
  type ComboboxOption,
  type IconName,
} from '@ui';
import { ADMIN_CONTEXT } from '@/vue/Composables/Admin/useAdminContext';
import { canPickMedia, type MediaPickerChoice } from '@/vue/Composables/Admin/Media/useMediaPicker';
import { canSearchPages, createPageSearch, PAGE_COLLECTION } from '@/vue/Composables/Admin/Page/pageSearch';
import { isAllowedLink } from '@/vue/Composables/Admin/Editor/NatheoEditor/natheoEditorUrls';
import type { NatheoEditorDialogProps } from '@/ts/Admin/Editor/NatheoEditor/NatheoEditor.type';
import type { AdminPage } from '@/ts/Admin/Api/AdminPage.type';

type LinkMode = 'page' | 'url';

const PAGE_HREF = /^P#(\d+)$/;

const props = defineProps<NatheoEditorDialogProps>();
const emit = defineEmits<{ close: [] }>();

const MediaPickerDialog = defineAsyncComponent(() => import('@admin/Modules/Media/Picker/MediaPickerDialog.vue'));

const context = inject(ADMIN_CONTEXT, null);
const pickable = canPickMedia(context);
const searchable = canSearchPages(context);
const finder = context && searchable ? createPageSearch(context.api) : null;
const lang = props.lang ?? context?.bootstrap.defaultLocale ?? 'fr';
const picking = ref(false);
const formId = `natheo-editor-link-${useId()}`;
const open = ref(true);
const existing = props.editor.isActive('link');
if (existing) props.editor.commands.extendMarkRange('link');
const { from, to } = props.editor.state.selection;
const selected = props.editor.state.doc.textBetween(from, to, ' ');
const href = ref<string>(existing ? String(props.editor.getAttributes('link').href ?? '') : '');
const text = ref(selected);
const error = ref<string>();
const pageError = ref<string>();
const existingPage = PAGE_HREF.exec(href.value);
const mode = ref<LinkMode>(searchable && (!existing || existingPage !== null) ? 'page' : 'url');
const page = ref<AdminPage | null>(null);
const pageId = ref<number | null>(existingPage ? Number(existingPage[1]) : null);

const modes: { value: LinkMode; label: string; icon: IconName }[] = [
  { value: 'page', label: props.t('admin_ui.natheo_editor.link_dialog.mode_page'), icon: 'file' },
  { value: 'url', label: props.t('admin_ui.natheo_editor.link_dialog.mode_url'), icon: 'link' },
];

// Page du lien existant, lue pour afficher son titre
if (context && existingPage && searchable) {
  context.api
    .get<AdminPage>(`${PAGE_COLLECTION}/${existingPage[1]}`)
    .then((found) => (page.value = found))
    .catch(() => undefined);
}

/**
 * Statut d'une page : désactivée avant son statut, en ligne seulement publiée et active
 * @param candidate
 */
const statusOf = (candidate: AdminPage): { label: string; tone: BadgeTone } => {
  if (candidate.disabled)
    return { label: props.t('admin_ui.natheo_editor.link_dialog.status_disabled'), tone: 'warning' };
  if (candidate.status === 'draft')
    return { label: props.t('admin_ui.natheo_editor.link_dialog.status_draft'), tone: 'warning' };
  if (candidate.status === 'archived')
    return { label: props.t('admin_ui.natheo_editor.link_dialog.status_archived'), tone: 'neutral' };
  return { label: props.t('admin_ui.natheo_editor.link_dialog.status_publish'), tone: 'success' };
};

/**
 * Adresse de la page sur le site dans la langue du texte
 * @param candidate
 */
const pathOf = (candidate: AdminPage): string => {
  const slug = candidate.translations.find((translation) => translation.locale === lang)?.slug ?? '';
  return `/${lang}/${candidate.category}/${slug}`;
};

const search = async (term: string, signal: AbortSignal): Promise<ComboboxOption<number>[]> =>
  ((await finder?.search(term, signal)) ?? [])
    .filter((candidate) => candidate.status !== 'archived')
    .map((candidate) => ({
      value: candidate.id,
      label: candidate.title,
      description: pathOf(candidate),
      badge: statusOf(candidate),
    }));

const pickPage = (option: ComboboxOption<number>): void => {
  const chosen = finder?.find(option.value);
  if (!chosen) return;
  page.value = chosen;
  pageId.value = chosen.id;
  pageError.value = undefined;
  if (text.value.trim() === '') text.value = chosen.title;
};

const changePage = (): void => {
  page.value = null;
  pageId.value = null;
};

const onChoose = (choice: MediaPickerChoice): void => {
  href.value = choice.url;
  if (text.value.trim() === '') text.value = choice.title;
  error.value = undefined;
};

const submit = (): void => {
  let url = href.value.trim();
  if (mode.value === 'page') {
    if (pageId.value === null) {
      pageError.value = props.t('admin_ui.natheo_editor.link_dialog.page_required');
      return;
    }
    url = `P#${pageId.value}`;
  } else if (!isAllowedLink(url)) {
    error.value = props.t('admin_ui.natheo_editor.link_dialog.error');
    return;
  }
  const label = text.value.trim() === '' ? (page.value?.title ?? url) : text.value;
  const chain = props.editor.chain().focus();
  // Texte inchangé : le lien est posé sur la sélection, qui garde sa mise en forme
  if (label === selected && from !== to) chain.setLink({ href: url });
  else
    chain.insertContentAt({ from, to }, { type: 'text', text: label, marks: [{ type: 'link', attrs: { href: url } }] });
  chain.run();
  open.value = false;
};

const remove = (): void => {
  props.editor.chain().focus().extendMarkRange('link').unsetLink().run();
  open.value = false;
};
</script>

<template>
  <UiDialog
    v-model:open="open"
    :title="
      existing ? t('admin_ui.natheo_editor.link_dialog.title_edit') : t('admin_ui.natheo_editor.link_dialog.title_new')
    "
    @close="emit('close')"
  >
    <form :id="formId" class="grid gap-4" novalidate @submit.prevent="submit">
      <div
        v-if="searchable"
        role="radiogroup"
        :aria-label="t('admin_ui.natheo_editor.link_dialog.destination')"
        class="inline-flex w-fit gap-0.5 rounded-[9px] bg-surface p-0.5"
      >
        <button
          v-for="choice in modes"
          :key="choice.value"
          type="button"
          role="radio"
          :aria-checked="mode === choice.value"
          class="inline-flex h-[30px] items-center gap-1.5 rounded-[7px] border-0 px-3 text-sm font-semibold"
          :class="
            mode === choice.value
              ? 'bg-bg text-fg shadow-[var(--panel-shadow),0_0_0_1px_var(--line)]'
              : 'bg-transparent text-fg-muted hover:text-fg'
          "
          @click="mode = choice.value"
        >
          <UiIcon :name="choice.icon" class="size-4" />
          {{ choice.label }}
        </button>
      </div>

      <UiField
        v-if="mode === 'page'"
        :label="t('admin_ui.natheo_editor.link_dialog.page')"
        :help="pageId === null ? t('admin_ui.natheo_editor.link_dialog.page_help') : undefined"
        :error="pageError"
        required
      >
        <UiCombobox
          v-if="pageId === null"
          :search="search"
          :placeholder="t('admin_ui.natheo_editor.link_dialog.page_placeholder')"
          :empty-text="t('admin_ui.natheo_editor.link_dialog.page_empty')"
          @select="pickPage"
        />
        <div v-else class="flex flex-wrap items-center gap-2.5 rounded-[10px] border border-line-strong px-3 py-2.5">
          <span class="flex min-w-0 flex-[1_1_200px] items-start gap-2">
            <UiIcon name="file" class="mt-0.5 size-4 shrink-0 text-fg-subtle" />
            <span class="grid min-w-0">
              <b class="truncate font-[650]">{{
                page?.title ?? t('admin_ui.natheo_editor.link_page', { id: pageId })
              }}</b>
              <small v-if="page" class="truncate text-xs text-fg-subtle">{{ pathOf(page) }}</small>
            </span>
          </span>
          <UiBadge v-if="page" :tone="statusOf(page).tone">{{ statusOf(page).label }}</UiBadge>
          <UiButton size="sm" @click="changePage">{{ t('admin_ui.natheo_editor.link_dialog.page_change') }}</UiButton>
        </div>
      </UiField>

      <template v-else>
        <template v-if="pickable">
          <UiButton icon="file" @click="picking = true">
            {{ t('admin_ui.natheo_editor.link_dialog.pick') }}
          </UiButton>
          <p class="m-0 flex items-center gap-3 text-xs text-fg-subtle" aria-hidden="true">
            <span class="h-px flex-1 bg-line" />{{ t('admin_ui.natheo_editor.link_dialog.or') }}
            <span class="h-px flex-1 bg-line" />
          </p>
        </template>
        <UiField
          :label="t('admin_ui.natheo_editor.link_dialog.url')"
          :help="t('admin_ui.natheo_editor.link_dialog.url_help')"
          :error="error"
          required
        >
          <UiInput v-model="href" autofocus @update:model-value="error = undefined" />
        </UiField>
      </template>

      <UiField :label="t('admin_ui.natheo_editor.link_dialog.text')">
        <UiInput v-model="text" />
      </UiField>
    </form>
    <template #footer>
      <UiButton v-if="existing" variant="danger-soft" size="sm" icon="trash" class="mr-auto" @click="remove">
        {{ t('admin_ui.natheo_editor.link_dialog.remove') }}
      </UiButton>
      <UiButton size="sm" icon="close" @click="open = false">
        {{ t('admin_ui.natheo_editor.link_dialog.cancel') }}
      </UiButton>
      <UiButton type="submit" variant="primary" size="sm" icon="link" :form="formId">
        {{
          existing
            ? t('admin_ui.natheo_editor.link_dialog.submit_edit')
            : t('admin_ui.natheo_editor.link_dialog.submit_new')
        }}
      </UiButton>
    </template>
  </UiDialog>
  <MediaPickerDialog v-if="pickable && picking" v-model:open="picking" type="file" :locale="lang" @choose="onChoose" />
</template>
