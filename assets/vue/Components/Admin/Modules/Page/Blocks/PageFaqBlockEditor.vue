<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Éditeur d'un bloc FAQ : FAQ choisie et recherche d'une autre ; sans la liste des FAQ, le bloc reste en lecture
 */
import { computed } from 'vue';
import { UiBadge, UiCombobox, UiField, UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useCan } from '@/vue/Composables/Admin/useCan';
import { FAQ_COLLECTION } from '@/vue/Composables/Admin/Page/pageContent';
import type { AdminFaq } from '@/ts/Admin/Api/AdminFaq.type';
import type { AdminPageBlock, AdminPageFaqBlock } from '@/ts/Admin/Api/AdminPage.type';
import type { ComboboxOption, ComboboxSearch } from '@/ts/Admin/Ui/Form/UiCombobox.type';

const props = defineProps<{ block: AdminPageBlock; index: number; readonly: boolean }>();

const { api, t } = useAdminContext();
const canSearch = useCan().canOperation('admin_faq_get_collection');
const content = computed(() => props.block.content as AdminPageFaqBlock);
const found = new Map<number, AdminFaq>();

const search: ComboboxSearch<number> = async (term, signal) => {
  const result = await api.getCollection<AdminFaq>(FAQ_COLLECTION, { search: term, itemsPerPage: 8 }, { signal });
  result.members.forEach((faq) => found.set(faq.id, faq));
  return result.members.map((faq) => ({
    value: faq.id,
    label: faq.title,
    description: t('page.block.faq_questions', { count: faq.questionCount }),
    badge: faq.disabled ? { label: t('page.block.faq_disabled'), tone: 'neutral' } : undefined,
  }));
};

const pick = (option: ComboboxOption<number>): void => {
  const faq = found.get(option.value);
  content.value.faq = { id: option.value, title: faq?.title ?? option.label, disabled: faq?.disabled ?? false };
};
</script>

<template>
  <div class="flex flex-col gap-4">
    <div class="flex items-center gap-3 rounded-md border border-line px-3.5 py-3">
      <UiIcon name="message" class="size-5 shrink-0 text-fg-subtle" />
      <span v-if="content.faq" class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
        <b class="truncate font-[650]">{{ content.faq.title }}</b>
        <UiBadge v-if="content.faq.disabled">{{ t('page.block.faq_disabled') }}</UiBadge>
      </span>
      <span v-else class="flex-1 text-sm text-fg-muted">{{ t('page.block.faq_none') }}</span>
    </div>
    <UiField
      v-if="!readonly && canSearch"
      :label="content.faq ? t('page.block.faq_change') : t('page.block.faq_choose')"
      :name="`blocks[${index}].content.faq`"
    >
      <UiCombobox :search="search" :placeholder="t('page.block.faq_placeholder')" @select="pick" />
    </UiField>
    <p v-else-if="!readonly" class="m-0 text-sm text-fg-muted">{{ t('page.block.faq_unavailable') }}</p>
  </div>
</template>
