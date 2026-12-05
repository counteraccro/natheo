<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Onglet Menus : un menu au plus par position ; un menu désactivé n'est proposé que s'il est déjà affiché
 */
import { computed, onMounted, shallowRef } from 'vue';
import { UiAlert, UiField, UiSelect } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { MENU_COLLECTION } from '@/vue/Composables/Admin/Page/pageContent';
import { usePageEditor } from '@/vue/Composables/Admin/Page/usePageEditor';
import MenuPositionZone from '@admin/Modules/Menu/MenuPositionZone.vue';
import type { AdminMenu } from '@/ts/Admin/Api/AdminMenu.type';
import type { MenuPosition } from '@/ts/Front/Api/Menu.type';

/** Menus lus pour les listes */
const MENU_PAGE_SIZE = 100;

const { api, t } = useAdminContext();
const POSITIONS: { value: MenuPosition; label: string }[] = [
  { value: 'header', label: t('page.menus.position_header') },
  { value: 'left', label: t('page.menus.position_left') },
  { value: 'right', label: t('page.menus.position_right') },
  { value: 'footer', label: t('page.menus.position_footer') },
];
const { editor } = usePageEditor();
const form = computed(() => editor.form.value!);
const lock = computed(() => editor.page.value?.menuLock ?? null);
const readonly = computed(() => editor.readOnly.value || (lock.value !== null && lock.value !== 'validation'));
const menus = shallowRef<AdminMenu[]>([]);

onMounted(async () => {
  try {
    menus.value = (await api.getCollection<AdminMenu>(MENU_COLLECTION, { itemsPerPage: MENU_PAGE_SIZE })).members;
  } catch {
    menus.value = [];
  }
});

const selected = (position: MenuPosition): number | null =>
  form.value.menus.find((menu) => menu.position === position)?.id ?? null;

/** Chemin d'erreur du menu de la position, celui de sa place dans le corps envoyé */
const menuPath = (position: MenuPosition): string => {
  const index = form.value.menus.findIndex((menu) => menu.position === position);
  return index === -1 ? `menus.${position}` : `menus[${index}]`;
};

const optionsFor = (position: MenuPosition) => {
  const current = selected(position);
  const list = menus.value.filter((menu) => menu.position === position && (!menu.disabled || menu.id === current));
  // Menu déjà affiché mais absent de la liste lue (droits, pagination) : gardé tel quel
  const kept = form.value.menus.find((menu) => menu.position === position && !list.some((item) => item.id === menu.id));
  return [
    { value: '', label: t('page.menus.none') },
    ...list.map((menu) => ({
      value: String(menu.id),
      label: menu.disabled ? t('page.menus.disabled', { name: menu.name }) : menu.name,
    })),
    ...(kept ? [{ value: String(kept.id), label: kept.name }] : []),
  ];
};

const choose = (position: MenuPosition, value: string | number | null | undefined): void => {
  const others = form.value.menus.filter((menu) => menu.position !== position);
  const menu = menus.value.find((item) => String(item.id) === String(value));
  form.value.menus = menu ? [...others, { id: menu.id, name: menu.name, position }] : others;
};

const lockText = computed(() => {
  switch (lock.value) {
    case 'forbidden':
      return t('page.menus.lock_forbidden');
    case 'archived':
      return t('page.menus.lock_archived');
    case 'pending':
      return t('page.menus.lock_pending');
    default:
      return '';
  }
});
</script>

<template>
  <div class="flex flex-col gap-5">
    <UiAlert v-if="lockText && !editor.readOnly.value" variant="info">{{ lockText }}</UiAlert>
    <p class="m-0 text-sm text-fg-muted">{{ t('page.menus.help') }}</p>
    <div class="grid gap-4 sm:grid-cols-2">
      <UiField
        v-for="position in POSITIONS"
        :key="position.value"
        :label="position.label"
        :name="menuPath(position.value)"
      >
        <div class="flex items-center gap-3">
          <MenuPositionZone :position="position.value" class="h-[29px] w-10 shrink-0" />
          <UiSelect
            :model-value="String(selected(position.value) ?? '')"
            :options="optionsFor(position.value)"
            :disabled="readonly"
            @update:model-value="choose(position.value, $event)"
          />
        </div>
      </UiField>
    </div>
  </div>
</template>
