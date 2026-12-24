<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Aide de 1re connexion masquée du tableau de bord, réaffichée par son bouton
 */
import { UiButton, UiIcon } from '@ui';
import AccountActionRow from '@admin/Modules/MyAccount/AccountActionRow.vue';
import type { Account } from '@/vue/Composables/Admin/Account/useAccount';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';

defineProps<{ account: Account }>();

const { t } = useAdminContext();
</script>

<template>
  <ul class="m-0 flex list-none flex-col p-0">
    <AccountActionRow :title="t('user.account.guide_title')" :help="t('user.account.guide_help')">
      <UiButton
        v-if="account.guideDismissed.value"
        size="sm"
        icon="eye"
        :loading="account.guideBusy.value"
        @click="account.showGuide()"
      >
        {{ t('user.account.guide_button') }}
      </UiButton>
      <span v-else class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-success" role="status">
        <UiIcon name="check-circle" class="size-4" />
        {{ t('user.account.guide_shown') }}
      </span>
    </AccountActionRow>
  </ul>
</template>
