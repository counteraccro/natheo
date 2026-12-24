<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Panneau Natheo-Studio des informations d'un élément : auteur, dates et informations du module, valeur en lien si
 * elle en a un
 */
import ScreenPanelHeader from '@admin/Themes/NatheoStudio/Screens/ScreenPanelHeader.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { FormMetaItem } from '@/vue/Composables/Admin/Screen/useFormMeta';

defineProps<{ meta: FormMetaItem[] }>();

const { t } = useAdminContext();
</script>

<template>
  <section class="rounded-lg border border-line bg-bg shadow-panel">
    <ScreenPanelHeader
      :title="t('admin_app.screen.meta_title')"
      :description="t('admin_app.screen.meta_description')"
      kind="info"
    />
    <dl class="m-0 flex flex-col gap-3 p-5 text-sm">
      <div v-for="item in meta" :key="item.name" class="flex justify-between gap-4">
        <dt class="shrink-0 text-fg-subtle">{{ item.label }}</dt>
        <dd class="m-0 min-w-0 text-right font-semibold [overflow-wrap:anywhere] text-fg" :title="item.title">
          <a v-if="item.href" :href="item.href" class="ui-ring rounded-sm text-primary underline underline-offset-3">{{
            item.value
          }}</a>
          <template v-else>{{ item.value }}</template>
        </dd>
      </div>
    </dl>
  </section>
</template>
