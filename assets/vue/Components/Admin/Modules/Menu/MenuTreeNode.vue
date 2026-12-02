<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Élément de l'arbre d'un menu et ses sous-éléments : poignée, destination, badges de ce qui le masque sur le site,
 * menu de la ligne pour le clavier ; remplacé par son éditeur quand il est ouvert
 */
import { computed } from 'vue';
import { UiBadge, UiDropdown, UiDropdownItem, UiDropdownSeparator, UiIcon, type IconName } from '@ui';
import MenuElementEditor from '@admin/Modules/Menu/MenuElementEditor.vue';
import MenuTreeNode from '@admin/Modules/Menu/MenuTreeNode.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useMenuTreeView } from '@/vue/Composables/Admin/Menu/menuTreeView';
import { countElements } from '@/vue/Composables/Admin/Menu/useMenuTree';
import { isPublishedPage } from '@/vue/Composables/Admin/Menu/menuPageStatus';
import type { AdminMenuElementLink, AdminMenuTreeElement } from '@/ts/Admin/Api/AdminMenu.type';

const props = defineProps<{
  element: AdminMenuTreeElement;
  depth: number;
  /** Un ancêtre est masqué */
  hiddenByParent: boolean;
  /** Un ancêtre mène à une page non publiée */
  offPage: boolean;
}>();

const { t } = useAdminContext();
const view = useMenuTreeView();
const { tree } = view;
const line = tree.line;

const readOnly = computed(() => view.readOnly());
const permissions = computed(() => view.permissions());
const location = computed(() => tree.find(props.element.id));
const parent = computed(() => location.value?.parent ?? null);
const siblingCount = computed(() => location.value?.siblings.length ?? 0);
const children = computed(() => props.element.children);
const open = computed(() => !view.closed.has(props.element.id));
const pagePublished = computed(() => isPublishedPage(props.element.page));
const dim = computed(() => props.element.disabled || props.hiddenByParent || props.offPage || !pagePublished.value);
const isOpenLine = computed(() => line.value !== null && line.value.id === props.element.id);
const addsChild = computed(
  () => line.value !== null && line.value.id === null && line.value.parentId === props.element.id
);

/** Destination montrée quand le libellé ne la dit pas déjà */
const destination = computed(() => {
  const { page, translations, label } = props.element;
  if (page) return page.title === label ? '' : page.title;
  return translations.find((row) => row.url)?.url ?? '';
});
const KINDS: Record<AdminMenuElementLink, { icon: IconName; label: string }> = {
  page: { icon: 'file', label: t('menu.structure.kind_page') },
  url: { icon: 'globe', label: t('menu.structure.kind_url') },
  none: { icon: 'heading', label: t('menu.structure.kind_none') },
};
const kind = computed(() => KINDS[props.element.link]);

const mark = computed(() => (view.drag.overId === props.element.id ? view.drag.place : null));
const MARKS = {
  before: 'shadow-[0_-2px_0_var(--primary)]',
  after: 'shadow-[0_2px_0_var(--primary)]',
  into: 'bg-primary-soft shadow-[inset_0_0_0_2px_var(--primary)]',
};

const addChild = async (): Promise<void> => {
  view.closed.delete(props.element.id);
  await view.openNew(props.element.id);
};
</script>

<template>
  <li :data-menu-node="element.id" :class="view.drag.id === element.id ? 'opacity-40' : ''">
    <div v-if="isOpenLine && line" class="my-1.5" data-menu-line>
      <MenuElementEditor :key="element.id" :tree="tree" :line="line" :read-only="readOnly" />
    </div>
    <div
      v-else
      class="relative flex min-h-10 items-center gap-1 rounded-[9px] px-1 py-0.5 hover:bg-surface"
      :class="[mark ? MARKS[mark] : '', depth > 0 ? 'menu-tree-branch' : '']"
      @dragover="view.dragOver(element, $event)"
      @dragleave="view.drag.overId === element.id && (view.drag.overId = null)"
      @drop="view.drop(element, $event)"
    >
      <span
        v-if="!readOnly"
        class="grid h-[30px] w-[22px] shrink-0 cursor-grab place-items-center rounded-sm text-fg-subtle hover:bg-bench-hover hover:text-fg"
        :title="t('menu.structure.handle')"
        draggable="true"
        aria-hidden="true"
        @dragstart="view.dragStart(element, $event)"
        @dragend="view.dragEnd()"
      >
        <UiIcon name="grip" class="size-4" />
      </span>
      <button
        v-if="children.length"
        type="button"
        class="grid size-[26px] shrink-0 place-items-center rounded-md border-0 bg-transparent text-fg-subtle hover:bg-bench-hover hover:text-fg"
        :aria-expanded="open"
        :aria-label="
          open
            ? t('menu.structure.collapse', { label: element.label })
            : t('menu.structure.expand', { label: element.label })
        "
        @click="view.toggleOpen(element.id)"
      >
        <UiIcon name="chevron-down" class="size-4 transition-transform" :class="open ? '' : '-rotate-90'" />
      </button>
      <span v-else class="size-[26px] shrink-0"></span>
      <button
        type="button"
        class="group flex min-w-0 flex-1 items-center gap-2 rounded-[7px] border-0 bg-transparent px-1.5 py-[5px] text-left"
        :aria-expanded="false"
        @click="view.openElement(element)"
      >
        <UiIcon :name="kind.icon" class="size-[15px] shrink-0 text-fg-subtle" :label="kind.label" />
        <span
          class="max-w-[60%] min-w-0 truncate font-[650] group-hover:text-primary"
          :class="dim ? 'text-fg-subtle' : 'text-fg'"
        >
          {{ element.label }}
        </span>
        <span v-if="destination" class="min-w-0 truncate text-xs text-fg-subtle">{{ destination }}</span>
      </button>
      <span class="flex flex-wrap justify-end gap-1">
        <UiBadge v-if="element.disabled" tone="warning">{{ t('menu.structure.badge_hidden') }}</UiBadge>
        <UiBadge v-else-if="hiddenByParent" :dot="false">{{ t('menu.structure.badge_hidden_parent') }}</UiBadge>
        <UiBadge v-if="!pagePublished" tone="warning">{{ t('menu.structure.badge_unpublished') }}</UiBadge>
        <UiBadge v-else-if="!element.disabled && !hiddenByParent && offPage" :dot="false">
          {{ t('menu.structure.badge_off_site') }}
        </UiBadge>
        <UiBadge v-if="element.target === '_blank'" :dot="false">
          <UiIcon name="external" class="size-3.5" />{{ t('menu.structure.badge_blank') }}
        </UiBadge>
        <UiBadge v-if="children.length && !open" :dot="false">
          {{ t('menu.structure.badge_children', { count: countElements(children) }) }}
        </UiBadge>
      </span>
      <UiDropdown
        v-if="!readOnly"
        :label="t('menu.structure.menu_label', { label: element.label })"
        icon="dots-vertical"
        icon-only
        variant="ghost"
        size="sm"
      >
        <UiDropdownItem icon="edit" @select="view.openElement(element)">
          {{ t('menu.structure.action_edit') }}
        </UiDropdownItem>
        <UiDropdownItem icon="plus" @select="addChild()">{{ t('menu.structure.action_add_child') }}</UiDropdownItem>
        <UiDropdownSeparator />
        <UiDropdownItem
          icon="arrow-up"
          :disabled="element.position <= 1"
          @select="view.move(element, { parentId: parent?.id ?? null, position: element.position - 1 })"
        >
          {{ t('menu.structure.action_up') }}
        </UiDropdownItem>
        <UiDropdownItem
          icon="arrow-down"
          :disabled="element.position >= siblingCount"
          @select="view.move(element, { parentId: parent?.id ?? null, position: element.position + 1 })"
        >
          {{ t('menu.structure.action_down') }}
        </UiDropdownItem>
        <UiDropdownItem icon="folder-move" @select="view.openMove(element)">
          {{ t('menu.structure.action_move') }}
        </UiDropdownItem>
        <UiDropdownItem v-if="parent" icon="chevron-left" @select="view.outdent(element)">
          {{ t('menu.structure.action_outdent', { label: parent.label }) }}
        </UiDropdownItem>
        <template v-if="permissions.disable || permissions.delete">
          <UiDropdownSeparator />
          <UiDropdownItem
            v-if="permissions.disable"
            :icon="element.disabled ? 'eye' : 'eye-slash'"
            @select="tree.toggle(element)"
          >
            {{ element.disabled ? t('menu.structure.action_show') : t('menu.structure.action_hide') }}
          </UiDropdownItem>
          <UiDropdownItem v-if="permissions.delete" icon="trash" danger @select="tree.remove(element)">
            {{ t('menu.structure.action_delete') }}
          </UiDropdownItem>
        </template>
      </UiDropdown>
    </div>
    <ol
      v-if="(children.length && open) || addsChild"
      class="menu-tree-level relative m-0 ml-[22px] list-none py-0 pr-0 pl-3.5"
    >
      <MenuTreeNode
        v-for="child in children"
        :key="child.id"
        :element="child"
        :depth="depth + 1"
        :hidden-by-parent="hiddenByParent || element.disabled"
        :off-page="offPage || !pagePublished"
      />
      <li v-if="addsChild && line" class="my-1.5" data-menu-line>
        <MenuElementEditor :tree="tree" :line="line" :read-only="false" />
      </li>
    </ol>
  </li>
</template>

<style scoped>
.menu-tree-level::before {
  content: '';
  position: absolute;
  top: 0;
  bottom: 14px;
  left: 0;
  border-left: 1px solid var(--line-strong);
}

.menu-tree-branch::before {
  content: '';
  position: absolute;
  top: 50%;
  left: -14px;
  width: 10px;
  border-top: 1px solid var(--line-strong);
}
</style>
