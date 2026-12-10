<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fermeture du compte : désactivation et suppression ou anonymisation selon les options du site ; un super
 * administrateur ne ferme pas son propre compte
 */
import { computed } from 'vue';
import { UiAlert, UiButton } from '@ui';
import AccountActionRow from '@admin/Modules/MyAccount/AccountActionRow.vue';
import type { Account } from '@/vue/Composables/Admin/Account/useAccount';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';

const props = defineProps<{ account: Account }>();

const { t, bootstrap } = useAdminContext();
const data = props.account.resource.data;
const userDeletion = bootstrap.options.userDeletion;
const deletion = computed(() => userDeletion ?? 'closed');
</script>

<template>
  <template v-if="data">
    <UiAlert v-if="data.founder" variant="info">{{ t('user.account.closure_founder') }}</UiAlert>
    <UiAlert v-else-if="!data.permissions.disable" variant="info">{{ t('user.account.closure_super_admin') }}</UiAlert>
    <ul v-else class="m-0 flex list-none flex-col p-0">
      <AccountActionRow :title="t('user.account.disable_title')" :help="t('user.account.disable_help')">
        <UiButton
          size="sm"
          variant="danger-soft"
          icon="ban"
          :disabled="account.closing.value"
          @click="account.disable()"
        >
          {{ t('user.account.disable_button') }}
        </UiButton>
      </AccountActionRow>
      <AccountActionRow
        :title="t('user.account.delete_title', { userDeletion: deletion })"
        :help="t('user.account.delete_help', { userDeletion: deletion })"
      >
        <UiButton
          v-if="data.permissions.delete"
          size="sm"
          variant="danger-soft"
          :icon="userDeletion === 'anonymize' ? 'eye-slash' : 'trash'"
          :disabled="account.closing.value"
          @click="account.remove()"
        >
          {{ t('user.account.delete_button', { userDeletion: deletion }) }}
        </UiButton>
      </AccountActionRow>
    </ul>
  </template>
</template>
