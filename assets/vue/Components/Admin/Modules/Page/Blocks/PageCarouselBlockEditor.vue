<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Éditeur d'un bloc carrousel : carrousel choisi et recherche d'un autre ; sans la liste des carrousels, le bloc reste
 * en lecture
 */
import { computed } from 'vue';
import { UiAlert, UiBadge, UiCombobox, UiField, UiIcon } from '@ui';
import CarouselFormatThumbnail from '@admin/Modules/Carousel/CarouselFormatThumbnail.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useCan } from '@/vue/Composables/Admin/useCan';
import { CAROUSEL_COLLECTION } from '@/vue/Composables/Admin/Page/pageContent';
import { useCarouselBlock } from '@/vue/Composables/Admin/Page/useCarouselBlock';
import type { AdminCarousel } from '@/ts/Admin/Api/AdminCarousel.type';
import type { AdminPageBlock, AdminPageCarouselBlock } from '@/ts/Admin/Api/AdminPage.type';
import type { ComboboxOption, ComboboxSearch } from '@/ts/Admin/Ui/Form/UiCombobox.type';

const props = defineProps<{ block: AdminPageBlock; index: number; readonly: boolean }>();

const { api, t } = useAdminContext();
const canSearch = useCan().canOperation('admin_carousel_get_collection');
const { carousel, describe } = useCarouselBlock(() => props.block);
const found = new Map<number, AdminCarousel>();

const notice = computed(() => {
  if (carousel.value?.disabled) return t('page.block.carousel_disabled_help');
  return carousel.value?.visibleImageCount === 0 ? t('page.block.carousel_empty_help') : null;
});

const search: ComboboxSearch<number> = async (term, signal) => {
  const result = await api.getCollection<AdminCarousel>(
    CAROUSEL_COLLECTION,
    { search: term, itemsPerPage: 8 },
    { signal }
  );
  result.members.forEach((item) => found.set(item.id, item));
  return result.members.map((item) => ({
    value: item.id,
    label: item.title,
    description: describe(item),
    badge: item.disabled ? { label: t('page.block.carousel_disabled'), tone: 'neutral' } : undefined,
  }));
};

const pick = (option: ComboboxOption<number>): void => {
  const item = found.get(option.value);
  if (item === undefined) return;
  const { id, title, disabled, format, imageCount, visibleImageCount } = item;
  (props.block.content as AdminPageCarouselBlock).carousel = {
    id,
    title,
    disabled,
    format,
    imageCount,
    visibleImageCount,
  };
};
</script>

<template>
  <div class="flex flex-col gap-4">
    <div class="flex items-center gap-3.5 rounded-md border border-line p-3">
      <template v-if="carousel">
        <CarouselFormatThumbnail :format="carousel.format" :pictures="[]" class="w-20 shrink-0" />
        <span class="min-w-0 flex-1">
          <span class="flex flex-wrap items-center gap-2">
            <b class="truncate font-[650]">{{ carousel.title }}</b>
            <UiBadge v-if="carousel.disabled">{{ t('page.block.carousel_disabled') }}</UiBadge>
          </span>
          <span class="block text-sm text-fg-muted">{{ describe(carousel) }}</span>
        </span>
      </template>
      <template v-else>
        <UiIcon name="image" class="size-5 shrink-0 text-fg-subtle" />
        <span class="flex-1 text-sm text-fg-muted">{{ t('page.block.carousel_none') }}</span>
      </template>
    </div>
    <UiAlert v-if="notice" variant="warning">{{ notice }}</UiAlert>
    <UiField
      v-if="!readonly && canSearch"
      :label="carousel ? t('page.block.carousel_change') : t('page.block.carousel_choose')"
      :name="`blocks[${index}].content.carousel`"
    >
      <UiCombobox :search="search" :placeholder="t('page.block.carousel_placeholder')" @select="pick" />
    </UiField>
    <p v-else-if="!readonly" class="m-0 text-sm text-fg-muted">{{ t('page.block.carousel_unavailable') }}</p>
  </div>
</template>
