<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Destinataires d'un email, colonne de la liste
 */
import { UiBadge } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { recipientsLabel } from '@admin/Modules/Mail/mailRecipients';
import type { AdminMail } from '@/ts/Admin/Api/AdminMail.type';

defineProps<{ row: Pick<AdminMail, 'recipients'> }>();

const { t } = useAdminContext();
</script>

<template>
  <UiBadge :tone="row.recipients === 'super_admins' ? 'primary' : 'neutral'" :dot="false">
    {{ t(recipientsLabel(row.recipients)) }}
  </UiBadge>
</template>
