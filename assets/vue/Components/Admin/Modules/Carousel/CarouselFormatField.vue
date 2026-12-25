<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Format d'un carrousel, choisi sur des schémas remplis avec ses images
 */
import { computed } from 'vue';
import { UiChoiceCards, UiField } from '@ui';
import CarouselFormatThumbnail from '@admin/Modules/Carousel/CarouselFormatThumbnail.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { CAROUSEL_FORMATS } from '@/vue/Composables/Admin/Carousel/carouselFormats';
import type { FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';
import type { AdminCarousel } from '@/ts/Admin/Api/AdminCarousel.type';
import type { CarouselFormat } from '@/ts/Global/Carousel/CarouselFormat.type';

const props = defineProps<{
  data: Partial<AdminCarousel>;
  screen: FormScreenState<AdminCarousel>;
  format?: CarouselFormat;
}>();
const emit = defineEmits<{ 'update:format': [CarouselFormat] }>();

const { t } = useAdminContext();
const { canEdit } = props.screen;
const options = computed(() =>
  CAROUSEL_FORMATS.map((format) => ({
    value: format.value,
    label: t(format.label),
    description: t(format.description),
  }))
);
const pictures = computed(() =>
  (props.data.images ?? [])
    .map(({ media }) => media.thumbnailUrl ?? media.url)
    .filter((url): url is string => url !== null)
);
</script>

<template>
  <div class="@container">
    <UiField :label="t('carousel.editor.section_format')" name="format" hide-label>
      <UiChoiceCards
        :model-value="format"
        :options="options"
        :disabled="!canEdit"
        class="grid gap-3 @md:grid-cols-3"
        @update:model-value="emit('update:format', $event)"
      >
        <template #thumbnail="{ option }">
          <CarouselFormatThumbnail :format="option.value" :pictures="pictures" />
        </template>
      </UiChoiceCards>
    </UiField>
  </div>
</template>
