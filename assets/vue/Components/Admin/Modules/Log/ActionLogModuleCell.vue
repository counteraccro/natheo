<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module d'une action du journal, par son nom
 */
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { moduleLabel } from '@/vue/Composables/Admin/Log/actionLogFormat';
import type { AdminActionLog } from '@/ts/Admin/Api/AdminActionLog.type';

defineProps<{ row: AdminActionLog }>();

const { menu } = useAdminContext();
</script>

<template>
  <span>{{ moduleLabel(menu.modules.value, row.module) }}</span>
</template>
