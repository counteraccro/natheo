<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Arbre des éléments d'un menu dans son formulaire : déplacements (poignée ou menu de la ligne), masquages et
 * suppressions enregistrés aussitôt, élément modifié dans sa ligne ; lecture seule sans poignée ni action
 */
import { computed, nextTick, ref, shallowRef, watch } from 'vue';
import { UiButton, UiIcon } from '@ui';
import MenuElementEditor from '@admin/Modules/Menu/MenuElementEditor.vue';
import MenuMoveDialog from '@admin/Modules/Menu/MenuMoveDialog.vue';
import MenuTreeNode from '@admin/Modules/Menu/MenuTreeNode.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { leaveGuard } from '@/vue/Composables/Admin/leaveGuard';
import { useMenuTree, type MenuTreePlacement } from '@/vue/Composables/Admin/Menu/useMenuTree';
import { provideMenuTreeView } from '@/vue/Composables/Admin/Menu/menuTreeView';
import type { FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';
import type { AdminMenu, AdminMenuTreeElement } from '@/ts/Admin/Api/AdminMenu.type';

const props = defineProps<{ data: Partial<AdminMenu>; screen: FormScreenState<AdminMenu> }>();

const { t, bootstrap } = useAdminContext();
const tree = useMenuTree(
  Number(props.data.id),
  props.data.elements ?? [],
  props.screen.resource,
  () => props.data.type,
  // Le formulaire ignore les écritures qu'il annonce lui-même : ses informations sont reprises du menu relu
  (menu) =>
    leaveGuard.amend(props.screen.descriptor.leaveKey, (data) => {
      data.elementCount = menu.elementCount;
      data.updatedAt = menu.updatedAt;
    })
);
const { elements, line, busy, savedAt, count } = tree;
const moving = shallowRef<AdminMenuTreeElement | null>(null);
const moveOpen = ref(false);

// Le menu relu par le formulaire apporte l'arbre à jour
watch(
  () => props.data.elements,
  (list) => tree.setElements(list ?? [])
);

const readOnly = computed(() => !props.screen.canEdit.value);
const permissions = computed(() => props.data.permissions ?? { edit: false, disable: false, delete: false });
const savedText = computed(() =>
  savedAt.value
    ? t('menu.structure.saved_at', {
        time: savedAt.value.toLocaleTimeString(bootstrap.locale, { hour: '2-digit', minute: '2-digit' }),
      })
    : t('menu.structure.saved')
);
const addsRoot = computed(() => line.value !== null && line.value.id === null && line.value.parentId === null);

const focusLine = async (): Promise<void> => {
  await nextTick();
  // Premier champ de saisie (recherche de page, libellé) plutôt que le choix de destination placé avant
  const line = document.querySelector<HTMLElement>('[data-menu-line]');
  (line?.querySelector<HTMLElement>('input:not([disabled])') ?? line?.querySelector<HTMLElement>('button'))?.focus();
};

const view = provideMenuTreeView(tree, {
  readOnly: () => readOnly.value,
  permissions: () => permissions.value,
  async openElement(element) {
    if (await tree.openElement(element)) await focusLine();
  },
  async openNew(parentId) {
    if (await tree.openNew(parentId)) await focusLine();
  },
  openMove(element) {
    moving.value = element;
    moveOpen.value = true;
  },
});

const moveTo = async (placement: MenuTreePlacement): Promise<void> => {
  if (!moving.value) return;
  await view.move(moving.value, placement);
};

const addRoot = async (): Promise<void> => {
  if (await tree.openNew(null)) await focusLine();
};
</script>

<template>
  <div class="flex min-w-0 flex-col gap-3" :aria-busy="busy">
    <div class="flex flex-wrap items-center gap-2.5">
      <span class="text-sm font-[550] text-fg-muted">{{ t('menu.structure.count', { count }) }}</span>
      <span v-if="!readOnly" class="flex items-center gap-1.5 text-xs text-fg-subtle" role="status">
        <UiIcon
          :name="busy ? 'refresh' : 'check-circle'"
          class="size-4"
          :class="busy ? 'animate-spin text-fg-subtle' : 'text-success'"
        />
        {{ busy ? t('menu.structure.saving') : savedText }}
      </span>
      <UiButton v-if="!readOnly && elements.length" size="sm" icon="plus" class="ml-auto" @click="addRoot()">
        {{ t('menu.structure.add') }}
      </UiButton>
    </div>

    <ol
      v-if="elements.length || addsRoot"
      class="m-0 grid list-none grid-cols-[minmax(0,1fr)] gap-0.5 rounded-xl border border-line bg-bg p-1.5"
      :aria-label="t('menu.structure.label')"
    >
      <MenuTreeNode
        v-for="element in elements"
        :key="element.id"
        :element="element"
        :depth="0"
        :hidden-by-parent="false"
        :off-page="false"
      />
      <li v-if="addsRoot && line" class="my-1.5" data-menu-line>
        <MenuElementEditor :tree="tree" :line="line" :read-only="false" />
      </li>
    </ol>
    <div
      v-else
      class="grid justify-items-center gap-1.5 rounded-xl border border-dashed border-line-strong px-5 py-9 text-center text-fg-muted"
    >
      <UiIcon name="list" class="size-7 text-fg-subtle" />
      <b class="text-fg">{{ t('menu.structure.empty_title') }}</b>
      <p class="m-0 mb-1.5 max-w-[44ch] text-sm">{{ t('menu.structure.empty_text') }}</p>
      <UiButton v-if="!readOnly" size="sm" variant="primary" icon="plus" @click="addRoot()">
        {{ t('menu.structure.add') }}
      </UiButton>
    </div>

    <p
      v-if="!readOnly && elements.length"
      class="m-0 flex gap-2 rounded-md bg-surface px-3 py-2.5 text-xs text-fg-muted"
    >
      <UiIcon name="info" class="mt-px size-4 shrink-0 text-fg-subtle" />
      <span>{{ t('menu.structure.note') }}</span>
    </p>

    <MenuMoveDialog v-model:open="moveOpen" :tree="tree" :element="moving" @move="moveTo" />
  </div>
</template>
