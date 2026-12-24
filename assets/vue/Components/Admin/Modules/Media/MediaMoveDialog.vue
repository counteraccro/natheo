<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Choix du dossier de destination ; un dossier déplacé et ses descendants ne peuvent pas être choisis
 */
import { computed, ref, watch } from 'vue';
import { UiButton, UiDialog, UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useMediaScreen } from '@/vue/Composables/Admin/Media/mediaScreen';
import { parseMediaKey, type MediaKey } from '@/vue/Composables/Admin/Media/mediaFormat';
import type { AdminMediaFolder } from '@/ts/Admin/Api/AdminMedia.type';

const props = defineProps<{ keys: MediaKey[] }>();
const open = defineModel<boolean>('open', { default: false });

const { t } = useAdminContext();
const { explorer, actions } = useMediaScreen();
const destination = ref('');
const moving = ref(false);

const forbidden = computed(() => {
  const ids = new Set<number>();
  props.keys
    .map(parseMediaKey)
    .filter((item) => item.folder)
    .forEach((item) => explorer.subtreeIds(item.id).forEach((id) => ids.add(id)));
  return ids;
});
const rows = computed(() => {
  const walk = (parent: number | null, depth: number): { folder: AdminMediaFolder; depth: number }[] =>
    explorer.childrenOf(parent).flatMap((folder) => [{ folder, depth }, ...walk(folder.id, depth + 1)]);
  return walk(null, 1);
});
const title = computed(() => {
  if (props.keys.length !== 1) return t('media.move.title_many', { count: props.keys.length });
  const { folder, id } = parseMediaKey(props.keys[0]);
  const name = folder
    ? explorer.folderById(id)?.name
    : (explorer.medias.value.find((media) => media.id === id)?.title ?? '');
  return t('media.move.title_one', { name: name ?? '' });
});

watch(open, (value) => {
  if (value) destination.value = '';
});

const submit = async (): Promise<void> => {
  moving.value = true;
  try {
    await actions.move(props.keys, destination.value === '' ? null : Number(destination.value));
    open.value = false;
  } finally {
    moving.value = false;
  }
};

const ROW = 'flex h-[34px] cursor-pointer items-center gap-2 rounded-[7px] px-2.5 hover:bg-surface';
</script>

<template>
  <UiDialog v-model:open="open" :title="title">
    <p class="m-0 text-fg-muted">{{ t('media.move.text') }}</p>
    <ul
      class="m-0 grid max-h-[300px] list-none gap-px overflow-auto rounded-[10px] border border-line p-1"
      role="radiogroup"
      :aria-label="t('media.move.destination')"
    >
      <li>
        <label :class="ROW">
          <input v-model="destination" type="radio" name="media-destination" value="" class="accent-primary" />
          <UiIcon name="image" class="size-4 text-primary" />{{ t('media.move.root') }}
        </label>
      </li>
      <li v-for="row in rows" :key="row.folder.id">
        <label
          :class="[ROW, forbidden.has(row.folder.id) && 'cursor-not-allowed text-fg-subtle hover:bg-transparent']"
          :style="{ paddingLeft: `${10 + row.depth * 18}px` }"
        >
          <input
            v-model="destination"
            type="radio"
            name="media-destination"
            :value="String(row.folder.id)"
            :disabled="forbidden.has(row.folder.id)"
            class="accent-primary"
          />
          <UiIcon
            name="folder"
            class="size-4"
            :class="forbidden.has(row.folder.id) ? 'text-fg-subtle' : 'text-primary'"
          />
          {{ row.folder.name }}
          <span v-if="forbidden.has(row.folder.id)" class="text-xs">({{ t('media.move.moved') }})</span>
        </label>
      </li>
    </ul>
    <template #footer>
      <UiButton size="sm" @click="open = false">{{ t('media.move.cancel') }}</UiButton>
      <UiButton size="sm" variant="primary" icon="folder-move" :loading="moving" @click="submit">
        {{ t('media.move.submit') }}
      </UiButton>
    </template>
  </UiDialog>
</template>
