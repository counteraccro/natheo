<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Carte d'identité du compte : avatar, nom, login et email, rôle, dates d'inscription et de connexion
 */
import { computed } from 'vue';
import AccountAvatar from '@admin/Modules/MyAccount/AccountAvatar.vue';
import UserRoleBadge from '@admin/Modules/User/UserRoleBadge.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { formatDate, formatDateTime } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { AdminAccount } from '@/ts/Admin/Api/AdminAccount.type';

const props = defineProps<{ account: AdminAccount; avatar: string | null }>();

const { t, bootstrap } = useAdminContext();
const name = computed(() => [props.account.firstname, props.account.lastname].filter(Boolean).join(' '));
</script>

<template>
  <div class="flex flex-col items-center gap-1.5 px-5 pt-6 pb-5 text-center">
    <AccountAvatar :src="avatar" :name="name || account.login" size="lg" />
    <strong class="mt-1.5 text-md [overflow-wrap:anywhere]">{{ name || account.login }}</strong>
    <span class="text-[13px] text-fg-muted [overflow-wrap:anywhere]">{{ account.login }}, {{ account.email }}</span>
    <UserRoleBadge :row="account" class="mt-1" />
  </div>
  <dl class="m-0 flex flex-col gap-3 border-t border-line p-5 text-sm">
    <div class="flex justify-between gap-4">
      <dt class="text-fg-subtle">{{ t('user.account.member_since') }}</dt>
      <dd class="m-0 text-right font-semibold">{{ formatDate(account.createdAt, bootstrap.locale) }}</dd>
    </div>
    <div class="flex justify-between gap-4">
      <dt class="text-fg-subtle">{{ t('user.account.logged_in_at') }}</dt>
      <dd class="m-0 text-right font-semibold">
        {{ account.lastLoginAt ? formatDateTime(account.lastLoginAt, bootstrap.locale) : t('user.editor.meta_never') }}
      </dd>
    </div>
  </dl>
</template>
