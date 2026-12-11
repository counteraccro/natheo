<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Rôle d'un utilisateur, colonne de la liste et compte de l'utilisateur : « Fondateur » à la place du rôle pour ce compte
 */
import { UiBadge, UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { userRoleLabel } from '@admin/Modules/User/userRoles';
import type { AdminUser } from '@/ts/Admin/Api/AdminUser.type';

defineProps<{ row: Pick<AdminUser, 'role' | 'founder'> }>();

const { t } = useAdminContext();
</script>

<template>
  <UiBadge v-if="row.founder" tone="primary" :dot="false">
    <UiIcon name="star" class="size-3.5" />
    {{ t('user.collection.founder') }}
  </UiBadge>
  <UiBadge v-else :tone="row.role === 'admin' || row.role === 'super_admin' ? 'primary' : 'neutral'" :dot="false">
    {{ t(userRoleLabel(row.role)) }}
  </UiBadge>
</template>
