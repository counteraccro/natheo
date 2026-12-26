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
import { useCarouselChoice } from '@/vue/Composables/Admin/Carousel/useCarouselChoice';
import type { AdminPageBlock, AdminPageCarouselBlock } from '@/ts/Admin/Api/AdminPage.type';
import type { ComboboxOption } from '@/ts/Admin/Ui/Form/UiCombobox.type';

const props = defineProps<{ block: AdminPageBlock; index: number; readonly: boolean }>();

const { t } = useAdminContext();
const canSearch = useCan().canOperation('admin_carousel_get_collection');
const { describe, notice, search, picked } = useCarouselChoice();
const carousel = computed(() => (props.block.content as AdminPageCarouselBlock).carousel);
const warning = computed(() => carousel.value && notice(carousel.value));

const pick = (option: ComboboxOption<number>): void => {
  const item = picked(option);
  if (item !== null) (props.block.content as AdminPageCarouselBlock).carousel = item;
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
            <UiBadge v-if="carousel.disabled">{{ t('carousel.choice.disabled') }}</UiBadge>
          </span>
          <span class="block text-sm text-fg-muted">{{ describe(carousel) }}</span>
        </span>
      </template>
      <template v-else>
        <UiIcon name="image" class="size-5 shrink-0 text-fg-subtle" />
        <span class="flex-1 text-sm text-fg-muted">{{ t('page.block.carousel_none') }}</span>
      </template>
    </div>
    <UiAlert v-if="warning" variant="warning">{{ warning }}</UiAlert>
    <UiField
      v-if="!readonly && canSearch"
      :label="carousel ? t('carousel.choice.change') : t('carousel.choice.choose')"
      :name="`blocks[${index}].content.carousel`"
    >
      <UiCombobox :search="search" :placeholder="t('carousel.choice.placeholder')" @select="pick" />
    </UiField>
    <p v-else-if="!readonly" class="m-0 text-sm text-fg-muted">{{ t('page.block.carousel_unavailable') }}</p>
  </div>
</template>
