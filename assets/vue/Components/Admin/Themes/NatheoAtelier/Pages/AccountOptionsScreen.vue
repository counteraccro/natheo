<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rendu Natheo-Atelier de Mes options : écrans du compte dans la liste de l'établi, une partie par catégorie dans le
 * volet
 */
import { onBeforeUnmount, watchEffect } from 'vue';
import { UiSkeleton } from '@ui';
import AtelierAccountList from '@admin/Themes/NatheoAtelier/AtelierAccountList.vue';
import AtelierAccountSection from '@admin/Themes/NatheoAtelier/AtelierAccountSection.vue';
import UserOptionRow from '@admin/Modules/MyAccount/UserOptionRow.vue';
import { useUserOptions } from '@/vue/Composables/Admin/Account/useUserOptions';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';

const { t, page } = useAdminContext();
const options = useUserOptions();

const current = { title: t('user.account_options.title'), icon: 'sliders' as const };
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
        <h1 class="m-0 text-[22px] leading-tight font-[650] tracking-[-0.01em]">
          {{ t('user.account_options.title') }}
        </h1>
        <p class="m-0 mt-1.5 max-w-[60ch] text-fg-muted">{{ t('user.account_options.description') }}</p>
      </div>
      <template v-if="options.loading.value">
        <div v-for="index in 2" :key="index" class="border-t border-line py-[22px]">
          <UiSkeleton :lines="3" />
        </div>
      </template>
      <AtelierAccountSection
        v-for="group in options.groups.value"
        v-else
        :key="group.category?.id ?? ''"
        :title="group.category?.title ?? t('user.account_options.title')"
        :description="group.category?.description ?? undefined"
      >
        <UserOptionRow v-for="option in group.options" :key="option.id" :option="option" :options="options" />
      </AtelierAccountSection>
    </div>
  </div>
</template>
