<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Informations Natheo-Atelier d'un élément en pied de volet, sous un filet : auteur, dates et informations du module,
 * valeur en lien si elle en a un
 */
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { FormMetaItem } from '@/vue/Composables/Admin/Screen/useFormMeta';

defineProps<{ meta: FormMetaItem[] }>();

const { t } = useAdminContext();
</script>

<template>
  <dl
    class="m-0 flex flex-wrap gap-x-8 gap-y-2 border-t border-line pt-[18px]"
    :aria-label="t('admin_app.screen.meta_title')"
  >
    <div v-for="item in meta" :key="item.name" class="grid gap-0.5">
      <dt class="text-[12.5px] text-fg-subtle">{{ item.label }}</dt>
      <dd class="m-0 text-[13.5px] font-semibold [overflow-wrap:anywhere]" :title="item.title">
        <a v-if="item.href" :href="item.href" class="ui-ring rounded-sm text-primary underline underline-offset-3">{{
          item.value
        }}</a>
        <template v-else>{{ item.value }}</template>
      </dd>
    </div>
  </dl>
</template>
