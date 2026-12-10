<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écran Mes options : une partie par catégorie d'options, chaque choix enregistré aussitôt ; carte d'identité du
 * compte dans la colonne de droite
 */
import { onBeforeUnmount, onMounted, shallowRef, watchEffect } from 'vue';
import { AdminPageHeader, UiSkeleton } from '@ui';
import AccountPanel from '@admin/Modules/MyAccount/AccountPanel.vue';
import UserOptionRow from '@admin/Modules/MyAccount/UserOptionRow.vue';
import AccountIdentityCard from '@admin/Modules/MyAccount/AccountIdentityCard.vue';
import { ACCOUNT_RESOURCE } from '@/vue/Composables/Admin/Account/useAccount';
import { useUserOptions } from '@/vue/Composables/Admin/Account/useUserOptions';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminAccount } from '@/ts/Admin/Api/AdminAccount.type';

const { t, page, api } = useAdminContext();
const options = useUserOptions();
const account = shallowRef<AdminAccount | null>(null);

onMounted(async () => {
  try {
    account.value = await api.get<AdminAccount>(ACCOUNT_RESOURCE);
  } catch {
    // La carte reste masquée, les options restent utilisables
  }
});

const current = { title: t('user.account_options.title'), icon: 'sliders' as const };
watchEffect(() => (page.value = current));
onBeforeUnmount(() => {
  if (page.value === current) page.value = null;
});
</script>

<template>
  <AdminPageHeader
    :title="t('user.account_options.title')"
    :description="t('user.account_options.description')"
    icon="sliders"
  />
  <div class="grid grid-cols-[minmax(0,1fr)_320px] items-start gap-5 max-xl:grid-cols-[minmax(0,1fr)]">
    <div class="flex min-w-0 flex-col gap-[18px]">
      <template v-if="options.loading.value">
        <section v-for="index in 2" :key="index" class="rounded-lg border border-line bg-bg p-5 shadow-panel">
          <UiSkeleton :lines="3" />
        </section>
      </template>
      <AccountPanel
        v-for="group in options.groups.value"
        v-else
        :key="group.category?.id ?? ''"
        :title="group.category?.title ?? t('user.account_options.title')"
        :description="group.category?.description ?? undefined"
        :icon="group.category?.id === 'personal_data' ? 'user' : 'sliders'"
      >
        <div class="flex flex-col gap-[22px]">
          <UserOptionRow v-for="option in group.options" :key="option.id" :option="option" :options="options" />
        </div>
      </AccountPanel>
    </div>
    <aside v-if="account" class="rounded-lg border border-line bg-bg shadow-panel max-xl:hidden xl:sticky xl:top-20">
      <AccountIdentityCard :account="account" :avatar="account.avatar" />
    </aside>
  </div>
</template>
