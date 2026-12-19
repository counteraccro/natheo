<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Planche de la médiathèque : sous-dossiers puis médias en rangées justifiées, chaque vignette gardant ses proportions
 */
import MediaFolderTile from '@admin/Modules/Media/MediaFolderTile.vue';
import MediaTile from '@admin/Modules/Media/MediaTile.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useMediaScreen } from '@/vue/Composables/Admin/Media/mediaScreen';

const { t } = useAdminContext();
const { explorer } = useMediaScreen();
const { folders, medias } = explorer;
</script>

<template>
  <ul
    v-if="folders.length"
    class="m-0 mb-[26px] grid list-none grid-cols-[repeat(auto-fill,minmax(200px,1fr))] gap-x-4 gap-y-[22px] p-0"
    :aria-label="t('media.explorer.folders')"
  >
    <MediaFolderTile v-for="folder in folders" :key="folder.id" :folder="folder" />
  </ul>
  <ul
    v-if="medias.length"
    class="m-0 flex list-none flex-wrap gap-x-3.5 gap-y-5 p-0 after:flex-[999_1_0] after:content-['']"
    :class="folders.length > 0 && 'border-t border-line pt-6'"
    :aria-label="t('media.explorer.medias')"
  >
    <MediaTile v-for="media in medias" :key="media.id" :media="media" />
  </ul>
</template>
