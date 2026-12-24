<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Vignette d'un média : miniature d'une image, couverture d'une vidéo avec sa durée, feuille portant l'extension
 * d'un document
 */
import { UiIcon } from '@ui';
import { formatDuration } from '@/vue/Composables/Admin/Media/mediaFormat';
import type { AdminMedia } from '@/ts/Admin/Api/AdminMedia.type';

withDefaults(defineProps<{ media: AdminMedia; size?: 'tile' | 'mini' }>(), { size: 'tile' });
</script>

<template>
  <template v-if="size === 'mini'">
    <img v-if="media.thumbnailUrl" :src="media.thumbnailUrl" alt="" loading="lazy" class="size-full object-cover" />
    <span v-else class="text-[10.5px] font-[750] text-fg uppercase">{{ media.extension }}</span>
  </template>
  <template v-else-if="media.type === 'file'">
    <span
      class="relative grid aspect-[0.72] w-[62%] place-items-end-start rounded-[3px] bg-bg p-[10%] shadow-[0_1px_2px_rgb(17_17_20/0.12),0_6px_14px_-6px_rgb(17_17_20/0.18)] transition-transform duration-200 group-data-selected:scale-[0.86]"
    >
      <span
        class="absolute inset-x-[10%] top-[12%] h-[38%] bg-[repeating-linear-gradient(var(--line)_0_2px,transparent_2px_9px)]"
        aria-hidden="true"
      />
      <span class="relative text-[22px] leading-none font-[750] tracking-[-0.02em] text-fg uppercase">
        {{ media.extension }}
      </span>
    </span>
  </template>
  <template v-else>
    <img
      v-if="media.thumbnailUrl"
      :src="media.thumbnailUrl"
      alt=""
      loading="lazy"
      class="size-full object-cover transition-[transform,border-radius] duration-200 group-hover:brightness-[.96] group-data-selected:scale-[0.86] group-data-selected:rounded"
    />
    <span v-else class="grid size-full place-items-center bg-code text-on-code-muted">
      <UiIcon :name="media.type === 'video' ? 'video' : 'image'" class="size-8" />
    </span>
    <template v-if="media.type === 'video'">
      <span
        class="absolute top-1/2 left-1/2 grid size-[42px] -translate-1/2 place-items-center rounded-full bg-image-badge/60 text-on-image-badge backdrop-blur-sm group-hover:bg-primary group-hover:text-on-primary group-data-selected:hidden"
        aria-hidden="true"
      >
        <UiIcon name="play" class="ml-0.5 size-5" />
      </span>
      <span
        v-if="media.duration !== null"
        aria-hidden="true"
        class="absolute right-2 bottom-2 h-5 rounded-[5px] bg-image-badge/70 px-1.5 text-[11.5px] leading-5 font-[650] text-on-image-badge tabular-nums group-data-selected:hidden"
      >
        {{ formatDuration(media.duration) }}
      </span>
    </template>
  </template>
</template>
