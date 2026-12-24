<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Barre flottante des actions sur la sélection : télécharger, déplacer et mettre à la corbeille, ou restaurer et
 * supprimer dans la corbeille
 */
import { computed } from 'vue';
import { UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useMediaScreen } from '@/vue/Composables/Admin/Media/mediaScreen';
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';

const { t } = useAdminContext();
const screen = useMediaScreen();
const { explorer, actions } = screen;
const keys = computed(() => [...explorer.selected.value]);

interface BulkAction {
  id: string;
  icon: IconName;
  label: string;
  danger?: boolean;
  run(): void;
}

const items = computed<BulkAction[]>(() =>
  explorer.place.value.trash
    ? [
        { id: 'restore', icon: 'undo', label: t('media.bulk.restore'), run: () => void actions.restore(keys.value) },
        {
          id: 'delete',
          icon: 'trash',
          label: t('media.bulk.delete'),
          danger: true,
          run: () => void actions.remove(keys.value),
        },
      ]
    : [
        {
          id: 'download',
          icon: 'download',
          label: t('media.bulk.download'),
          run: () => void actions.download(keys.value),
        },
        { id: 'move', icon: 'folder-move', label: t('media.bulk.move'), run: () => screen.moveTo(keys.value) },
        {
          id: 'trash',
          icon: 'trash',
          label: t('media.bulk.trash'),
          danger: true,
          run: () => void actions.trash(keys.value),
        },
      ]
);
</script>

<template>
  <div
    v-if="keys.length"
    class="fixed bottom-6 left-1/2 z-[45] flex -translate-x-1/2 items-center gap-0.5 rounded-xl bg-tooltip py-1.5 pr-1.5 pl-4 text-on-tooltip shadow-lg"
    role="region"
    :aria-label="t('media.bulk.label')"
  >
    <b class="mr-1.5 text-[13.5px] font-[650] whitespace-nowrap">{{
      t('media.bulk.selected', { count: keys.length })
    }}</b>
    <span class="mx-1.5 h-5 w-px bg-on-tooltip/25" aria-hidden="true" />
    <button
      v-for="item in items"
      :key="item.id"
      type="button"
      class="ui-ring inline-flex h-[34px] items-center gap-[7px] rounded-lg px-[11px] text-[13.5px] font-semibold whitespace-nowrap hover:bg-on-tooltip/15"
      :class="item.danger && 'text-[color-mix(in_srgb,var(--danger)_55%,var(--on-tooltip))]'"
      @click="item.run()"
    >
      <UiIcon :name="item.icon" class="size-4" />{{ item.label }}
    </button>
    <button
      type="button"
      class="ui-ring grid size-[34px] place-items-center rounded-lg hover:bg-on-tooltip/15"
      :aria-label="t('media.bulk.clear')"
      @click="explorer.clearSelection()"
    >
      <UiIcon name="close" class="size-4" />
    </button>
  </div>
</template>
