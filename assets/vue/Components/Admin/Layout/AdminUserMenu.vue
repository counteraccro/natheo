<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.3
 * Entrées du menu utilisateur des thèmes : mon compte, mes options, site public, déconnexion
 */
import UiDropdownItem from '@admin/Ui/Overlay/UiDropdownItem.vue';
import UiDropdownSeparator from '@admin/Ui/Overlay/UiDropdownSeparator.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';

const { t, bootstrap } = useAdminContext();
</script>

<template>
  <UiDropdownItem icon="user" :href="`${bootstrap.basePath}account`">{{
    t('admin_app.user_menu.my_account')
  }}</UiDropdownItem>
  <UiDropdownItem icon="sliders" :href="`${bootstrap.basePath}account/options`">{{
    t('admin_app.user_menu.my_options')
  }}</UiDropdownItem>
  <UiDropdownItem icon="globe" :href="bootstrap.site.url" target="_blank">
    {{ t('admin_app.user_menu.view_site') }}
    <span class="sr-only">{{ t('admin_app.user_menu.new_tab') }}</span>
  </UiDropdownItem>
  <UiDropdownSeparator />
  <UiDropdownItem icon="logout" :href="bootstrap.urls.logout">{{ t('admin_app.user_menu.logout') }}</UiDropdownItem>
</template>
