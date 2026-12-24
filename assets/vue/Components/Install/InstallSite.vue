<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Réglages du site et contenu de démonstration
 */
import { UiButton, UiCheckbox, UiField, UiForm, UiInput, UiSegmentedControl } from '@ui';
import InstallFooter from '@/vue/Components/Install/InstallFooter.vue';
import InstallHeading from '@/vue/Components/Install/InstallHeading.vue';
import { useInstallContext } from '@/vue/Composables/Install/useInstallContext';

const { bootstrap, t, installation } = useInstallContext();
const { site, demo, errors, busy } = installation;
const locales = Object.entries(bootstrap.languages).map(([value, { name }]) => ({ value, label: name }));
</script>

<template>
  <InstallHeading :title="t('installation.site.title')" :lead="t('installation.site.lead')" />
  <slot />
  <UiForm :errors="errors.site" @submit="installation.submitSite()">
    <UiField :label="t('installation.site.name')" name="name" required>
      <UiInput v-model="site.name" autocomplete="off" class="h-10" />
    </UiField>
    <UiField :label="t('installation.site.locale')" name="locale">
      <UiSegmentedControl v-model="site.locale" :options="locales" class="w-fit" />
    </UiField>
    <UiField :label="t('installation.site.address')" name="address" required>
      <UiInput v-model="site.address" type="url" autocomplete="off" class="h-10" />
    </UiField>
    <UiCheckbox v-model="demo" :label="t('installation.site.demo')" :description="t('installation.site.demo_help')" />
    <InstallFooter back>
      <UiButton type="submit" variant="primary" class="h-10" :loading="busy">
        {{ t('installation.layout.button_continue') }}
      </UiButton>
    </InstallFooter>
  </UiForm>
</template>
