<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Images d'un carrousel dans leur ordre : déplacement (poignée ou boutons), retrait et légende dans une langue ;
 * lecture seule sans poignée ni bouton
 */
import { nextTick, onBeforeUnmount, onMounted, useTemplateRef } from 'vue';
import Sortable from 'sortablejs';
import { UiButton, UiField, UiIcon, UiInput } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useFormContext } from '@/vue/Composables/Admin/Ui/formContext';
import { captionOf } from '@/vue/Composables/Admin/Carousel/carouselImages';
import type { AdminCarouselImage } from '@/ts/Admin/Api/AdminCarousel.type';

const props = defineProps<{
  images: AdminCarouselImage[];
  locale: string;
  /** Nom de la langue */
  language: string;
  readOnly: boolean;
}>();
const emit = defineEmits<{
  move: [from: number, to: number];
  remove: [index: number];
  caption: [index: number, caption: string];
}>();

const { t } = useAdminContext();
const form = useFormContext();
const list = useTemplateRef<HTMLElement>('list');

const captionPath = (image: AdminCarouselImage, index: number): string =>
  `images[${index}].translations[${image.translations.findIndex((item) => item.locale === props.locale)}].caption`;
const mediaErrors = (index: number): string[] => form?.errors.messagesFor(`images[${index}].media`) ?? [];

/** Bouton d'une ligne, à retrouver après un déplacement ou un retrait */
const focusButton = (index: number, action: string): void => {
  const row = list.value?.querySelectorAll<HTMLElement>('[data-carousel-image]')[index];
  const button = row?.querySelector<HTMLButtonElement>(`[data-action="${action}"]`);
  if (button?.disabled) row?.querySelector<HTMLButtonElement>('[data-action]:not(:disabled)')?.focus();
  else button?.focus();
};
const move = async (from: number, to: number, action: string): Promise<void> => {
  emit('move', from, to);
  await nextTick();
  focusButton(to, action);
};
const remove = async (index: number): Promise<void> => {
  emit('remove', index);
  await nextTick();
  focusButton(Math.min(index, props.images.length - 1), 'remove');
};

let sortable: Sortable | null = null;
onMounted(() => {
  if (!list.value || props.readOnly) return;
  let next: Node | null = null;
  sortable = Sortable.create(list.value, {
    handle: '[data-carousel-handle]',
    draggable: '[data-carousel-image]',
    animation: 150,
    onStart: (event) => (next = event.item.nextSibling),
    onEnd(event) {
      // Ligne remise à sa place : Vue la redessine dans le nouvel ordre
      event.from.insertBefore(event.item, next);
      if (event.oldDraggableIndex !== undefined && event.newDraggableIndex !== undefined) {
        emit('move', event.oldDraggableIndex, event.newDraggableIndex);
      }
    },
  });
});
onBeforeUnmount(() => sortable?.destroy());
</script>

<template>
  <ol
    ref="list"
    class="m-0 list-none divide-y divide-line rounded-lg border border-line p-0"
    :aria-label="t('carousel.images.list_label')"
  >
    <li
      v-for="(image, index) in images"
      :key="image.media.id"
      data-carousel-image
      class="grid items-start gap-x-2.5 bg-bg p-2.5 first:rounded-t-lg last:rounded-b-lg @lg:items-center @lg:gap-x-3"
      :class="
        readOnly
          ? 'grid-cols-[88px_minmax(0,1fr)] @lg:grid-cols-[128px_minmax(0,1fr)]'
          : 'grid-cols-[22px_88px_minmax(0,1fr)] pl-1.5 @lg:grid-cols-[24px_128px_minmax(0,1fr)]'
      "
    >
      <span
        v-if="!readOnly"
        data-carousel-handle
        class="grid h-[58px] cursor-grab touch-none place-items-center rounded-md text-fg-subtle hover:bg-surface-hover hover:text-fg @lg:h-20"
        :title="t('carousel.images.move')"
      >
        <UiIcon name="grip" class="size-4" />
      </span>
      <span
        class="grid h-[58px] place-items-center overflow-hidden rounded-md bg-surface text-fg-subtle @lg:h-20"
        :class="image.media.trashed && 'opacity-45 grayscale'"
      >
        <img
          v-if="image.media.thumbnailUrl ?? image.media.url"
          :src="(image.media.thumbnailUrl ?? image.media.url)!"
          :alt="image.media.alt ?? ''"
          loading="lazy"
          class="size-full object-cover"
        />
        <UiIcon v-else name="image" class="size-6" />
      </span>
      <div class="grid min-w-0 gap-1.5">
        <div class="flex min-w-0 items-center gap-0.5">
          <b class="mr-2 min-w-0 flex-1 truncate text-[13.5px] font-semibold" :title="image.media.title">
            {{ image.media.title }}
          </b>
          <template v-if="!readOnly">
            <UiButton
              variant="ghost"
              size="sm"
              icon="arrow-up"
              data-action="up"
              :disabled="index === 0"
              :aria-label="t('carousel.images.move_up', { title: image.media.title })"
              @click="move(index, index - 1, 'up')"
            />
            <UiButton
              variant="ghost"
              size="sm"
              icon="arrow-down"
              data-action="down"
              :disabled="index === images.length - 1"
              :aria-label="t('carousel.images.move_down', { title: image.media.title })"
              @click="move(index, index + 1, 'down')"
            />
            <UiButton
              variant="ghost"
              size="sm"
              icon="close"
              data-action="remove"
              :aria-label="t('carousel.images.remove', { title: image.media.title })"
              @click="remove(index)"
            />
          </template>
        </div>
        <p v-if="readOnly" class="m-0 text-sm text-fg-muted" :lang="locale">
          {{ captionOf(image, locale) || t('carousel.images.no_caption') }}
        </p>
        <UiField
          v-else
          :name="captionPath(image, index)"
          :label="t('carousel.images.caption_label', { title: image.media.title, language })"
          hide-label
        >
          <UiInput
            :model-value="captionOf(image, locale)"
            :maxlength="255"
            :lang="locale"
            :placeholder="t('carousel.images.caption_placeholder')"
            @update:model-value="emit('caption', index, String($event ?? ''))"
          />
        </UiField>
        <p
          v-for="message in mediaErrors(index)"
          :key="message"
          class="m-0 flex items-center gap-1.5 text-[12.5px] font-medium text-danger"
        >
          <UiIcon name="exclamation-circle" class="size-3.5 shrink-0" />{{ message }}
        </p>
        <p v-if="image.media.trashed" class="m-0 flex items-center gap-1.5 text-[12.5px] text-warning">
          <UiIcon name="trash" class="size-3.5 shrink-0" />{{ t('carousel.images.trashed') }}
        </p>
        <p v-else-if="!image.media.alt" class="m-0 flex items-center gap-1.5 text-[12.5px] text-warning">
          <UiIcon name="exclamation-circle" class="size-3.5 shrink-0" />{{ t('carousel.images.no_alt') }}
        </p>
      </div>
    </li>
  </ol>
</template>
