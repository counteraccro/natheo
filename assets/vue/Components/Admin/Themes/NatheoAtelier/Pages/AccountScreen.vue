<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rendu Natheo-Atelier de Mon compte : écrans du compte dans la liste de l'établi, profil, mot de passe, aide masquée
 * et fermeture du compte dans le volet
 */
import { onBeforeUnmount, watchEffect } from 'vue';
import { UiSkeleton } from '@ui';
import AtelierAccountList from '@admin/Themes/NatheoAtelier/AtelierAccountList.vue';
import AtelierAccountSection from '@admin/Themes/NatheoAtelier/AtelierAccountSection.vue';
import AccountProfileFields from '@admin/Modules/MyAccount/AccountProfileFields.vue';
import AccountPasswordFields from '@admin/Modules/MyAccount/AccountPasswordFields.vue';
import AccountGuideList from '@admin/Modules/MyAccount/AccountGuideList.vue';
import AccountClosureList from '@admin/Modules/MyAccount/AccountClosureList.vue';
import { useAccount } from '@/vue/Composables/Admin/Account/useAccount';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';

const { t, page } = useAdminContext();
const account = useAccount();
const { data } = account.resource;

const current = { title: t('user.account.title'), icon: 'user' as const };
watchEffect(() => (page.value = current));
onBeforeUnmount(() => {
  if (page.value === current) page.value = null;
});
</script>

<template>
  <AtelierAccountList hidden />
  <div class="min-h-0 min-w-0 overflow-auto bg-bg">
    <div class="max-w-[760px] px-10 pt-[26px] pb-10 max-md:p-5">
      <div class="pb-5">
        <h1 class="m-0 text-[22px] leading-tight font-[650] tracking-[-0.01em]">{{ t('user.account.title') }}</h1>
        <p class="m-0 mt-1.5 max-w-[60ch] text-fg-muted">{{ t('user.account.description') }}</p>
      </div>
      <template v-if="!data">
        <div v-for="index in 3" :key="index" class="border-t border-line py-[22px]">
          <UiSkeleton :lines="3" />
        </div>
      </template>
      <template v-else>
        <AtelierAccountSection
          :title="t('user.account.section_profile')"
          :description="t('user.account.section_profile_description')"
        >
          <AccountProfileFields :account="account" />
        </AtelierAccountSection>
        <AtelierAccountSection
          :title="t('user.account.section_password')"
          :description="t('user.account.section_password_description')"
        >
          <AccountPasswordFields :account="account" />
        </AtelierAccountSection>
        <AtelierAccountSection
          v-if="account.guideDismissed.value !== null"
          :title="t('user.account.section_guide')"
          :description="t('user.account.section_guide_description')"
        >
          <AccountGuideList :account="account" />
        </AtelierAccountSection>
        <AtelierAccountSection
          :title="t('user.account.section_closure')"
          :description="t('user.account.section_closure_description')"
          danger
        >
          <AccountClosureList :account="account" />
        </AtelierAccountSection>
      </template>
    </div>
  </div>
</template>
