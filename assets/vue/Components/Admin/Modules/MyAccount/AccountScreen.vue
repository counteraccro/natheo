<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écran Mon compte : profil, mot de passe, aide masquée et fermeture du compte, carte d'identité et lien vers les
 * options dans la colonne de droite
 */
import { onBeforeUnmount, watchEffect } from 'vue';
import { AdminPageHeader, UiButton, UiSkeleton } from '@ui';
import AccountPanel from '@admin/Modules/MyAccount/AccountPanel.vue';
import AccountProfileFields from '@admin/Modules/MyAccount/AccountProfileFields.vue';
import AccountPasswordFields from '@admin/Modules/MyAccount/AccountPasswordFields.vue';
import AccountGuideList from '@admin/Modules/MyAccount/AccountGuideList.vue';
import AccountClosureList from '@admin/Modules/MyAccount/AccountClosureList.vue';
import AccountIdentityCard from '@admin/Modules/MyAccount/AccountIdentityCard.vue';
import AccountActionRow from '@admin/Modules/MyAccount/AccountActionRow.vue';
import { useAccount } from '@/vue/Composables/Admin/Account/useAccount';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';

const { t, page, bootstrap } = useAdminContext();
const account = useAccount();
const { data } = account.resource;

const current = { title: t('user.account.title'), icon: 'user' as const };
watchEffect(() => (page.value = current));
onBeforeUnmount(() => {
  if (page.value === current) page.value = null;
});
</script>

<template>
  <AdminPageHeader :title="t('user.account.title')" :description="t('user.account.description')" icon="user" />
  <div class="grid grid-cols-[minmax(0,1fr)_320px] items-start gap-5 max-xl:grid-cols-[minmax(0,1fr)]">
    <div class="flex min-w-0 flex-col gap-[18px]">
      <template v-if="!data">
        <section v-for="index in 3" :key="index" class="rounded-lg border border-line bg-bg p-5 shadow-panel">
          <UiSkeleton :lines="3" />
        </section>
      </template>
      <template v-else>
        <AccountPanel
          :title="t('user.account.section_profile')"
          :description="t('user.account.section_profile_description')"
          icon="user"
        >
          <AccountProfileFields :account="account" />
        </AccountPanel>
        <AccountPanel
          :title="t('user.account.section_password')"
          :description="t('user.account.section_password_description')"
          icon="lock"
        >
          <AccountPasswordFields :account="account" />
        </AccountPanel>
        <AccountPanel
          v-if="account.guideDismissed.value !== null"
          :title="t('user.account.section_guide')"
          :description="t('user.account.section_guide_description')"
          icon="info"
        >
          <AccountGuideList :account="account" />
        </AccountPanel>
        <AccountPanel
          :title="t('user.account.section_closure')"
          :description="t('user.account.section_closure_description')"
          icon="exclamation-circle"
          danger
        >
          <AccountClosureList :account="account" />
        </AccountPanel>
      </template>
    </div>
    <aside class="flex flex-col gap-5 xl:sticky xl:top-20">
      <section v-if="data" class="rounded-lg border border-line bg-bg shadow-panel">
        <AccountIdentityCard :account="data" :avatar="account.avatar.value" />
      </section>
      <section class="rounded-lg border border-line bg-bg p-5 shadow-panel">
        <ul class="m-0 flex list-none flex-col p-0">
          <AccountActionRow :title="t('user.account_options.title')" :help="t('user.account_options.summary')">
            <UiButton size="sm" icon="sliders" :href="`${bootstrap.basePath}account/options`">
              {{ t('user.account.options_open') }}
            </UiButton>
          </AccountActionRow>
        </ul>
      </section>
    </aside>
  </div>
</template>
