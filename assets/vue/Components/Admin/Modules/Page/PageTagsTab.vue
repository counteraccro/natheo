<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Onglet Tags : tags de la page, recherche d'un tag et création d'un tag absent quand elle est permise
 */
import { computed } from 'vue';
import { randomHexColor, UiButton, UiCombobox, UiField, UiIcon } from '@ui';
import { notify } from '@/vue/Composables/Global/toast';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useCan } from '@/vue/Composables/Admin/useCan';
import { TAG_COLLECTION } from '@/vue/Composables/Admin/Page/pageContent';
import { usePageEditor } from '@/vue/Composables/Admin/Page/usePageEditor';
import type { AdminTag } from '@/ts/Admin/Api/AdminTag.type';
import type { ComboboxOption, ComboboxSearch } from '@/ts/Admin/Ui/Form/UiCombobox.type';

/** Valeur de l'option qui crée le tag saisi */
const CREATE = 0;

const { api, t, bootstrap } = useAdminContext();
const { canOperation } = useCan();
const canCreate = canOperation('admin_tag_post');
const { editor } = usePageEditor();
const form = computed(() => editor.form.value!);
const readonly = computed(() => editor.readOnly.value);
const found = new Map<number, AdminTag>();
let lastTerm = '';

const search: ComboboxSearch<number> = async (term, signal) => {
  lastTerm = term.trim();
  const result = await api.getCollection<AdminTag>(TAG_COLLECTION, { search: lastTerm, itemsPerPage: 8 }, { signal });
  const chosen = new Set(form.value.tags.map((tag) => tag.id));
  const options: ComboboxOption<number>[] = result.members.map((tag) => {
    found.set(tag.id, tag);
    return {
      value: tag.id,
      label: tag.label,
      disabled: chosen.has(tag.id),
      note: chosen.has(tag.id) ? t('page.tags.already') : undefined,
      badge: tag.disabled ? { label: t('page.tags.disabled'), tone: 'neutral' } : undefined,
    };
  });
  const exact = result.members.some((tag) => tag.label.toLocaleLowerCase() === lastTerm.toLocaleLowerCase());
  if (canCreate && lastTerm !== '' && !exact) {
    options.push({ value: CREATE, label: t('page.tags.create', { label: lastTerm }) });
  }
  return options;
};

const create = async (label: string): Promise<void> => {
  try {
    const tag = await api.post<AdminTag>(TAG_COLLECTION, {
      color: randomHexColor(),
      translations: bootstrap.locales.map((locale) => ({ locale, label })),
    });
    form.value.tags.push({ id: tag.id, label: tag.label, color: tag.color, disabled: tag.disabled });
    notify('success', t('page.tags.created', { label: tag.label }));
  } catch (caught) {
    const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
    notify('danger', error.title, error.detail ?? undefined);
  }
};

const pick = (option: ComboboxOption<number>): void => {
  if (option.value === CREATE) {
    void create(lastTerm);
    return;
  }
  const tag = found.get(option.value);
  if (tag && !form.value.tags.some((item) => item.id === tag.id)) {
    form.value.tags.push({ id: tag.id, label: tag.label, color: tag.color, disabled: tag.disabled });
  }
};

const remove = (id: number): void => {
  form.value.tags = form.value.tags.filter((tag) => tag.id !== id);
};
</script>

<template>
  <div class="flex flex-col gap-5">
    <ul v-if="form.tags.length" class="m-0 flex list-none flex-wrap gap-2 p-0" :aria-label="t('page.tags.label')">
      <li
        v-for="tag in form.tags"
        :key="tag.id"
        class="inline-flex items-center gap-1.5 rounded-full border border-line py-1 pr-1 pl-2.5 text-sm"
      >
        <span class="size-2.5 rounded-full" :style="{ backgroundColor: tag.color }" aria-hidden="true"></span>
        {{ tag.label }}
        <UiButton
          v-if="!readonly"
          size="sm"
          variant="ghost"
          icon="close"
          class="size-6 p-0"
          :aria-label="t('page.tags.remove', { label: tag.label })"
          @click="remove(tag.id)"
        />
      </li>
    </ul>
    <p v-else class="m-0 flex items-center gap-2 text-sm text-fg-muted">
      <UiIcon name="tag" class="size-4" />{{ t('page.tags.empty') }}
    </p>
    <UiField
      v-if="!readonly"
      :label="t('page.tags.add')"
      name="tags"
      :help="canCreate ? t('page.tags.create_help') : undefined"
    >
      <UiCombobox :search="search" :placeholder="t('page.tags.placeholder')" @select="pick" />
    </UiField>
  </div>
</template>
