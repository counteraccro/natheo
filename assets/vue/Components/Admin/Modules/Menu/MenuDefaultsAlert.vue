<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Alerte au-dessus de la liste des menus : zone de la page sans menu par défaut actif (les deux côtés comptent
 * ensemble, comme sur le site) et position qui en a plusieurs
 */
import { computed, onMounted, onScopeDispose, ref } from 'vue';
import { UiAlert } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { onResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import { MENU_POSITIONS } from '@/vue/Composables/Admin/Menu/menuLayouts';
import type { CollectionScreenState } from '@/ts/Admin/Screen/CollectionScreen.type';
import type { AdminMenu, AdminMenuDefaultCount } from '@/ts/Admin/Api/AdminMenu.type';
import type { MenuPosition } from '@/ts/Front/Api/Menu.type';

/** Ressource des menus par défaut actifs par position */
const COUNTS = '/admin/menu_default_counts';

const props = defineProps<{ screen: CollectionScreenState<AdminMenu> }>();

const { t, api } = useAdminContext();
const counts = ref<Partial<Record<MenuPosition, number>> | null>(null);
const count = (position: MenuPosition): number => counts.value?.[position] ?? 0;

const missing = computed(() => {
  if (counts.value === null) return [];
  return [
    count('header') === 0 && t('menu.alert.missing_header'),
    count('left') + count('right') === 0 && t('menu.alert.missing_side'),
    count('footer') === 0 && t('menu.alert.missing_footer'),
  ].filter((line): line is string => line !== false);
});
const multiple = computed(() =>
  MENU_POSITIONS.filter((position) => count(position.value) > 1).map((position) =>
    t('menu.alert.multiple_line', { position: t(position.label), count: count(position.value) })
  )
);

const load = async (): Promise<void> => {
  try {
    const result = await api.getCollection<AdminMenuDefaultCount>(COUNTS);
    counts.value = Object.fromEntries(result.members.map((member) => [member.position, member.count]));
  } catch {
    counts.value = null;
  }
};

onMounted(() => void load());
onScopeDispose(onResourceChange(props.screen.descriptor.resource, () => void load()));
</script>

<template>
  <div v-if="missing.length || multiple.length" class="mb-4 flex flex-col gap-3">
    <UiAlert v-if="missing.length" variant="warning" :title="t('menu.alert.missing_title', { count: missing.length })">
      <ul class="m-0 list-disc pl-5">
        <li v-for="line in missing" :key="line">{{ line }}</li>
      </ul>
      <p class="m-0 mt-1">{{ t('menu.alert.missing_help') }}</p>
    </UiAlert>
    <UiAlert v-if="multiple.length" variant="warning" :title="t('menu.alert.multiple_title')">
      <ul class="m-0 list-disc pl-5">
        <li v-for="line in multiple" :key="line">{{ line }}</li>
      </ul>
      <p class="m-0 mt-1">{{ t('menu.alert.multiple_help') }}</p>
    </UiAlert>
  </div>
</template>
