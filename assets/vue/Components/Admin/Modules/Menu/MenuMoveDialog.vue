<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Choix du nouveau parent d'un élément de menu, rangé à la fin de ce niveau ; l'élément et ses descendants ne sont
 * pas proposés
 */
import { computed, nextTick, ref, watch } from 'vue';
import { UiButton, UiDialog, UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { moveTargets, type MenuTree, type MenuTreePlacement } from '@/vue/Composables/Admin/Menu/useMenuTree';
import type { AdminMenuTreeElement } from '@/ts/Admin/Api/AdminMenu.type';

const props = defineProps<{ tree: MenuTree; element: AdminMenuTreeElement | null }>();
const open = defineModel<boolean>('open', { default: false });
const emit = defineEmits<{ move: [placement: MenuTreePlacement] }>();

const { t } = useAdminContext();
const ROOT = '';
const destination = ref(ROOT);
const list = ref<HTMLElement | null>(null);

const currentParent = computed(() => (props.element ? (props.tree.find(props.element.id)?.parent?.id ?? null) : null));
const rows = computed(() => (props.element ? moveTargets(props.tree.elements.value, props.element.id) : []));
const title = computed(() => t('menu.move.title', { label: props.element?.label ?? '' }));
const text = computed(() => t('menu.move.text', { count: props.element ? props.element.children.length : 0 }));

// Le dialogue natif donne le focus à la liste défilante, où les flèches ne changent pas le choix
watch(open, async (value) => {
  if (!value) return;
  destination.value = currentParent.value === null ? ROOT : String(currentParent.value);
  await nextTick();
  list.value?.querySelector<HTMLInputElement>('input:checked')?.focus();
});

const submit = (): void => {
  const parentId = destination.value === ROOT ? null : Number(destination.value);
  const siblings = parentId === null ? props.tree.elements.value : props.tree.find(parentId)?.element.children;
  const count = (siblings ?? []).filter((sibling) => sibling.id !== props.element?.id).length;
  open.value = false;
  emit('move', { parentId, position: count + 1 });
};

const ROW = 'flex min-h-[38px] cursor-pointer items-center gap-2.5 rounded-[8px] px-2.5 hover:bg-surface';
</script>

<template>
  <UiDialog v-model:open="open" :title="title" size="lg">
    <p class="m-0 text-fg-muted">{{ text }}</p>
    <ul
      ref="list"
      class="m-0 grid max-h-[340px] list-none gap-px overflow-auto rounded-[10px] border border-line p-1"
      role="radiogroup"
      :aria-label="t('menu.move.destination')"
    >
      <li>
        <label :class="[ROW, 'font-[650]']">
          <input v-model="destination" type="radio" name="menu-destination" :value="ROOT" class="accent-primary" />
          <UiIcon name="list" class="size-4 text-primary" />
          <span class="min-w-0 flex-1">{{ t('menu.move.root') }}</span>
          <span v-if="currentParent === null" class="text-xs font-medium text-fg-subtle">
            {{ t('menu.move.current') }}
          </span>
        </label>
      </li>
      <li v-for="row in rows" :key="row.element.id">
        <label :class="ROW" :style="{ paddingLeft: `${10 + (row.depth + 1) * 20}px` }">
          <input
            v-model="destination"
            type="radio"
            name="menu-destination"
            :value="String(row.element.id)"
            class="accent-primary"
          />
          <span class="min-w-0 flex-1 truncate font-[550]">{{ row.element.label }}</span>
          <span v-if="currentParent === row.element.id" class="text-xs font-medium text-fg-subtle">
            {{ t('menu.move.current') }}
          </span>
        </label>
      </li>
    </ul>
    <template #footer>
      <UiButton size="sm" @click="open = false">{{ t('menu.move.cancel') }}</UiButton>
      <UiButton size="sm" variant="primary" icon="folder-move" @click="submit">{{ t('menu.move.submit') }}</UiButton>
    </template>
  </UiDialog>
</template>
