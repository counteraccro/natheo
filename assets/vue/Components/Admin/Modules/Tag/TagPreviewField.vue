<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Aperçu du tag en cours d'édition au rendu du thème actif du site
 */
import SitePreview from '@admin/App/Screen/SitePreview.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';
import type { AdminTag } from '@/ts/Admin/Api/AdminTag.type';

const props = defineProps<{ data: Partial<AdminTag>; screen: FormScreenState<AdminTag> }>();

const { t } = useAdminContext();
const tagIn = (locale: string) => ({
  id: props.data.id ?? 0,
  label: props.data.translations?.find((translation) => translation.locale === locale)?.label ?? '',
  color: props.data.color ?? '#000000',
});
</script>

<template>
  <SitePreview
    path="tag/preview"
    :data="tagIn"
    :locales="screen.locales"
    :initial-locale="screen.currentLocale"
    :title="t('tag.editor.preview')"
    :help="t('tag.editor.preview_help')"
    :dark-label="t('tag.editor.preview_dark')"
  />
</template>
