<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Position d'un menu, colonne de la liste : repère et libellé
 */
import { computed } from 'vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { menuPosition } from '@/vue/Composables/Admin/Menu/menuLayouts';
import MenuPositionZone from '@admin/Modules/Menu/MenuPositionZone.vue';

const props = defineProps<{ value: unknown }>();

const { t } = useAdminContext();
const position = computed(() => menuPosition(String(props.value ?? '')));
</script>

<template>
  <span class="inline-flex items-center gap-2 whitespace-nowrap">
    <MenuPositionZone :position="position.value" class="h-5 w-7" />
    {{ t(position.label) }}
  </span>
</template>
