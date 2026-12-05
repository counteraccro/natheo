<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Élément ouvert dans l'arbre d'un menu : destination (page du site, lien externe ou aucun lien), libellé et
 * adresse par langue, ouverture dans un nouvel onglet ; Échap pour annuler, lecture seule sans modification
 */
import { computed, ref } from 'vue';
import {
  UiAlert,
  UiBadge,
  UiButton,
  UiCombobox,
  UiField,
  UiForm,
  UiIcon,
  UiInput,
  UiSkeleton,
  UiSwitch,
  UiTabs,
  type ComboboxOption,
  type IconName,
} from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useCan } from '@/vue/Composables/Admin/useCan';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import { type MenuElementMode, type MenuTree, type MenuTreeLine } from '@/vue/Composables/Admin/Menu/useMenuTree';
import { isPublishedPage, pageStatusBadge, pagePath } from '@/vue/Composables/Admin/Menu/menuPageStatus';
import { pageOption } from '@/vue/Composables/Admin/Menu/menuPageSearch';
import { createPageSearch, PAGE_SEARCH_OPERATION } from '@/vue/Composables/Admin/Page/pageSearch';
import { MENU_ELEMENT_LAYOUTS, menuTypeLabel } from '@/vue/Composables/Admin/Menu/menuLayouts';
import MenuLayoutThumbnail from '@admin/Modules/Menu/MenuLayoutThumbnail.vue';

const props = defineProps<{ tree: MenuTree; line: MenuTreeLine; readOnly: boolean }>();

/** Début d'adresse proposé, gardé hors du template où vue-tsc lit « // » comme un commentaire */
const URL_PLACEHOLDER = 'https://';

const { t, api, bootstrap } = useAdminContext();
/** Sans le module Pages, une page déjà liée reste affichée sans pouvoir être choisie */
const canPickPage = useCan().canOperation(PAGE_SEARCH_OPERATION);
const ALL_MODES: { value: MenuElementMode; icon: IconName; label: string }[] = [
  { value: 'page', icon: 'file', label: t('menu.line.mode_page') },
  { value: 'url', icon: 'globe', label: t('menu.line.mode_url') },
  { value: 'none', icon: 'heading', label: t('menu.line.mode_none') },
];
const locales = bootstrap.locales;
const tabs = locales.map((code) => ({ id: code, label: localeName(code, bootstrap.locale) }));
const prefixes = Object.fromEntries(locales.map((code, index) => [code, `translations[${index}]`]));
const active = ref(bootstrap.locale);
const { data, errors, loading, saving, conflict } = props.line.resource;
const mode = props.line.mode;
const isNew = props.line.id === null;
const searching = ref(false);
const finder = createPageSearch(api);
// Un élément lié à une page garde ce choix pour pouvoir y revenir
const modes = ALL_MODES.filter((choice) => canPickPage || choice.value !== 'page' || mode.value === 'page');

const parentLabel = computed(() =>
  props.line.parentId === null ? null : (props.tree.find(props.line.parentId)?.element.label ?? null)
);
const heading = computed(() => {
  if (props.readOnly) return t('menu.line.heading_view');
  if (!isNew) return t('menu.line.heading_edit');
  return parentLabel.value !== null
    ? t('menu.line.heading_new_child', { label: parentLabel.value })
    : t('menu.line.heading_new');
});

const dirty = computed(() => props.tree.lineDirty.value);
const showLayout = computed(() => props.tree.lineLayout.value);
const menuType = computed(() => props.tree.menuType.value ?? 'header_menu_deroulant');
/** « Comme le menu » (null) puis chaque mise en page */
const layoutChoices = computed(() => [
  {
    value: null,
    label: t('menu.line.layout_inherit', { type: t(menuTypeLabel(menuType.value)) }),
    thumbnail: menuType.value,
  },
  ...MENU_ELEMENT_LAYOUTS.map((layout) => ({ value: layout.value, label: t(layout.label), thumbnail: layout.value })),
]);
const page = computed(() => data.value?.page ?? null);
const canChoose = computed(() => !props.readOnly && canPickPage);
const showSearch = computed(() => canChoose.value && (page.value === null || searching.value));
const rowOf = (locale: string) => data.value?.translations.find((row) => row.locale === locale);
const pageTitle = (locale: string): string =>
  page.value?.translations.find((translation) => translation.locale === locale)?.title ?? page.value?.title ?? '';
const pageSlug = (locale: string): string =>
  page.value?.translations.find((translation) => translation.locale === locale)?.slug ?? '';

const search = async (term: string, signal: AbortSignal): Promise<ComboboxOption<number>[]> =>
  (await finder.search(term, signal)).map((candidate) => pageOption(t, bootstrap.locale, candidate));

const pick = (option: ComboboxOption<number>): void => {
  const chosen = finder.find(option.value);
  if (!chosen) return;
  props.tree.selectPage(chosen);
  searching.value = false;
};

const setText = (locale: string, field: 'label' | 'url', value: unknown): void => {
  const row = rowOf(locale);
  if (row) row[field] = String(value ?? '');
};

const setBlank = (blank: boolean): void => {
  if (data.value) data.value.target = blank ? '_blank' : '_self';
};

const useTitle = (locale: string): void => {
  const row = rowOf(locale);
  if (row) row.label = pageTitle(locale);
};
</script>

<template>
  <UiForm
    tag="div"
    :errors="errors"
    id-prefix="menu-element"
    :aria-label="heading"
    class="gap-5! rounded-lg bg-bg px-5 pt-[18px] pb-4"
    :class="readOnly ? 'shadow-[0_0_0_1px_var(--line-strong)]' : 'shadow-[0_0_0_2px_var(--primary)]'"
    @keydown.esc.stop="tree.cancelLine()"
  >
    <div class="flex flex-wrap items-center gap-x-3.5 gap-y-2.5">
      <p class="m-0 flex-[1_1_200px] text-md font-[650]">{{ heading }}</p>
      <UiButton v-if="readOnly" size="sm" icon="close" :aria-label="t('menu.line.close')" @click="tree.cancelLine()" />
    </div>
    <UiSkeleton v-if="loading || !data" :lines="5" />
    <template v-else>
      <UiAlert v-if="conflict" variant="warning" :title="t('menu.line.conflict_title')">
        {{ t('menu.line.conflict_text') }}
        <template #action>
          <UiButton size="sm" icon="refresh" @click="tree.reloadLine()">{{ t('menu.line.reload') }}</UiButton>
        </template>
      </UiAlert>

      <div class="flex flex-col gap-2">
        <span :id="`menu-element-mode-${line.id ?? 'new'}`" class="text-sm font-semibold text-fg">
          {{ t('menu.line.destination') }}
        </span>
        <div
          class="inline-flex w-max gap-0.5 rounded-[9px] bg-surface p-[3px]"
          role="radiogroup"
          :aria-labelledby="`menu-element-mode-${line.id ?? 'new'}`"
        >
          <button
            v-for="choice in modes"
            :key="choice.value"
            type="button"
            role="radio"
            :aria-checked="mode === choice.value"
            :disabled="readOnly"
            class="inline-flex h-[30px] items-center gap-1.5 rounded-[7px] border-0 px-3 text-sm font-semibold"
            :class="
              mode === choice.value
                ? 'bg-bg text-fg shadow-[var(--panel-shadow),0_0_0_1px_var(--line)]'
                : 'bg-transparent text-fg-muted hover:text-fg'
            "
            @click="tree.setMode(choice.value)"
          >
            <UiIcon :name="choice.icon" class="size-4" />
            {{ choice.label }}
          </button>
        </div>
        <p v-if="mode === 'none'" class="m-0 text-xs text-fg-subtle">{{ t('menu.line.mode_none_help') }}</p>
      </div>

      <UiField v-if="mode === 'page'" name="page" :label="t('menu.line.page')" required>
        <UiCombobox
          v-if="showSearch"
          :search="search"
          :placeholder="t('menu.line.page_placeholder')"
          :empty-text="t('menu.line.page_empty')"
          @select="pick"
        />
        <div
          v-else-if="page"
          class="flex flex-wrap items-center gap-2.5 rounded-[10px] border border-line-strong px-3 py-2.5"
        >
          <span class="flex min-w-0 flex-[1_1_220px] items-start gap-2">
            <UiIcon name="file" class="mt-0.5 size-4 shrink-0 text-fg-subtle" />
            <span class="grid min-w-0">
              <b class="truncate font-[650]">{{ pageTitle(active) }}</b>
              <small class="truncate text-xs text-fg-subtle">{{
                pagePath(active, page.category, pageSlug(active))
              }}</small>
            </span>
          </span>
          <UiBadge :tone="pageStatusBadge(t, page).tone">{{ pageStatusBadge(t, page).label }}</UiBadge>
          <UiButton v-if="canChoose" size="sm" @click="searching = true">{{ t('menu.line.page_change') }}</UiButton>
        </div>
        <p v-if="page && !isPublishedPage(page)" class="m-0 mt-2 flex gap-1.5 text-xs text-warning">
          <UiIcon name="exclamation-circle" class="size-4 shrink-0" />{{ t('menu.line.page_unpublished') }}
        </p>
      </UiField>

      <UiTabs v-model="active" :tabs="tabs" :label="t('menu.line.languages')" :error-prefixes="prefixes">
        <template v-for="(tab, index) in tabs" :key="tab.id" #[tab.id]>
          <div class="flex flex-col gap-[18px]">
            <UiField
              v-if="mode === 'url'"
              :name="`translations[${index}].url`"
              :label="t('menu.line.url', { language: tab.label })"
              :help="t('menu.line.url_help')"
              required
            >
              <UiInput
                :model-value="rowOf(tab.id)?.url ?? ''"
                :disabled="readOnly"
                :placeholder="URL_PLACEHOLDER"
                @update:model-value="setText(tab.id, 'url', $event)"
                @keydown.enter.prevent
              />
            </UiField>
            <UiField
              :name="`translations[${index}].label`"
              :label="t('menu.line.label', { language: tab.label })"
              required
            >
              <UiInput
                :model-value="rowOf(tab.id)?.label ?? ''"
                :disabled="readOnly"
                :maxlength="255"
                @update:model-value="setText(tab.id, 'label', $event)"
                @keydown.enter.prevent
              />
            </UiField>
            <p
              v-if="mode === 'page' && page && !readOnly && rowOf(tab.id)?.label !== pageTitle(tab.id)"
              class="-mt-3 mb-0 text-xs text-fg-subtle"
            >
              {{ t('menu.line.page_title', { title: pageTitle(tab.id) }) }}
              <button
                type="button"
                class="border-0 bg-transparent p-0 font-semibold text-primary underline-offset-2 hover:underline"
                @click="useTitle(tab.id)"
              >
                {{ t('menu.line.page_title_use') }}
              </button>
            </p>
          </div>
        </template>
      </UiTabs>

      <UiSwitch
        v-if="!showLayout && mode !== 'none'"
        :model-value="data?.target === '_blank'"
        :label="t('menu.line.blank')"
        :description="t('menu.line.blank_help')"
        :disabled="readOnly"
        @update:model-value="setBlank"
      />

      <UiField v-if="showLayout" name="layout" :label="t('menu.line.layout')" :help="t('menu.line.layout_help')">
        <template #default="{ id, describedBy }">
          <div
            :id="id"
            role="radiogroup"
            :aria-labelledby="`${id}-label`"
            :aria-describedby="describedBy"
            class="flex flex-wrap gap-2"
          >
            <label
              v-for="choice in layoutChoices"
              :key="choice.value ?? 'inherit'"
              class="grid w-[120px] gap-1.5 rounded-lg border border-line-strong bg-bg p-1.5 text-xs leading-tight font-semibold has-checked:border-primary has-checked:shadow-[0_0_0_1px_var(--primary)] has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary has-enabled:cursor-pointer has-enabled:hover:border-field has-disabled:not-has-checked:opacity-55"
            >
              <input
                type="radio"
                class="sr-only"
                :name="`${id}-layout`"
                :checked="(data?.layout ?? null) === choice.value"
                :disabled="readOnly"
                @change="data && (data.layout = choice.value)"
              />
              <MenuLayoutThumbnail
                :type="choice.thumbnail"
                position="header"
                :selected="(data?.layout ?? null) === choice.value"
              />
              <span class="flex items-center gap-1.5">
                <span
                  v-if="(data?.layout ?? null) === choice.value"
                  class="size-1.5 shrink-0 rounded-full bg-primary"
                  aria-hidden="true"
                />
                {{ choice.label }}
              </span>
            </label>
          </div>
        </template>
      </UiField>
    </template>
    <div v-if="!readOnly" class="flex flex-wrap items-center gap-2 border-t border-line pt-4">
      <span class="mr-auto flex items-center gap-1.5 text-sm text-fg-subtle" role="status">
        <span class="size-2 rounded-full" :class="dirty ? 'bg-warning' : 'bg-success'" aria-hidden="true"></span>
        {{ dirty ? t('menu.line.dirty') : t('menu.line.clean') }}
      </span>
      <UiButton size="sm" :disabled="saving" @click="tree.cancelLine()">{{ t('menu.line.cancel') }}</UiButton>
      <UiButton
        size="sm"
        variant="primary"
        icon="check"
        :loading="saving"
        :disabled="loading || conflict"
        @click="tree.saveLine()"
      >
        {{ isNew ? t('menu.line.create') : t('menu.line.save') }}
      </UiButton>
    </div>
  </UiForm>
</template>
