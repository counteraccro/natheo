<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Carrousel cité par un texte : format, titre, nombre d'images et avertissement s'il est absent du site ; son numéro
 * quand il n'est pas lisible
 */
import { computed, watch } from 'vue';
import { UiIcon } from '@ui';
import CarouselFormatThumbnail from '@admin/Modules/Carousel/CarouselFormatThumbnail.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useCarouselChoice } from '@/vue/Composables/Admin/Carousel/useCarouselChoice';
import { useCarouselReferences } from '@/vue/Composables/Admin/Editor/NatheoEditor/carouselReferences';

const props = defineProps<{ id: number }>();

const { t } = useAdminContext();
const { describe, notice } = useCarouselChoice();
const references = useCarouselReferences();
const reference = computed(() => references.get(props.id));
const carousel = computed(() => (reference.value?.status === 'found' ? reference.value.carousel : null));
const missing = computed(() => reference.value?.status === 'missing');
const warning = computed(() => carousel.value && notice(carousel.value));

// Relu aussi quand un changement d'écran a vidé les carrousels connus
watch(
  () => [props.id, reference.value === undefined] as const,
  ([id, unknown]) => {
    if (unknown) void references.load(id);
  },
  { immediate: true }
);
</script>

<template>
  <span class="flex items-center gap-3.5">
    <CarouselFormatThumbnail v-if="carousel" :format="carousel.format" :pictures="[]" class="w-20 shrink-0" />
    <span
      v-else
      class="grid aspect-16/10 w-20 shrink-0 place-items-center rounded-md"
      :class="missing ? 'bg-warning-soft text-warning' : 'bg-surface text-fg-subtle'"
    >
      <UiIcon :name="missing ? 'exclamation-triangle' : 'carousel'" class="size-5" />
    </span>
    <span class="min-w-0 flex-1">
      <b class="block truncate font-[650] text-fg">
        <template v-if="carousel">{{ carousel.title }}</template>
        <template v-else-if="missing">{{ t('admin_ui.natheo_editor.carousel.missing') }}</template>
        <template v-else>{{ t('admin_ui.natheo_editor.carousel.unknown', { id }) }}</template>
      </b>
      <span v-if="carousel" class="block text-sm text-fg-muted">{{ describe(carousel) }}</span>
      <span v-else-if="missing" class="block text-sm text-fg-muted">
        {{ t('admin_ui.natheo_editor.carousel.unknown', { id }) }}
      </span>
      <span v-if="warning" class="mt-1 flex items-start gap-1.5 text-sm text-warning">
        <UiIcon name="exclamation-triangle" class="mt-0.5 size-4 shrink-0" />{{ warning }}
      </span>
    </span>
  </span>
</template>
