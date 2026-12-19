<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rôle d'un token public, colonne de la liste ; un token du back-office a les droits de l'utilisateur
 */
import { computed } from 'vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { API_TOKEN_ROLES } from '@admin/Modules/ApiToken/apiTokenTypes';
import type { AdminApiToken } from '@/ts/Admin/Api/AdminApiToken.type';

const props = defineProps<{ row: AdminApiToken }>();

const { t } = useAdminContext();
const role = computed(() => API_TOKEN_ROLES.find((option) => option.value === props.row.role));
</script>

<template>
  <span v-if="role">{{ t(role.label) }}</span>
  <span v-else class="text-fg-subtle">{{ t('api_token.collection.role_user') }}</span>
</template>
