<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Volet Natheo-Atelier d'un élément à côté de sa liste, avec le lien de retour à la liste sur écran étroit
 */
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useScreenGroup } from '@/vue/Composables/Admin/Screen/useScreenGroup';

const props = defineProps<{
  /** Route de la liste */
  back: string;
  /** Libellé du lien hors d'un groupe d'écrans */
  backLabel: string;
}>();

const { t } = useAdminContext();
const router = useRouter();
const route = useRoute();
const group = useScreenGroup();
const backHref = computed(() => router.resolve({ name: props.back, query: route.query }).href);
</script>

<template>
  <div class="max-w-[760px] px-10 pt-[26px] pb-10 max-md:p-5">
    <a
      :href="backHref"
      class="mb-3 hidden items-center gap-1.5 font-semibold text-fg-muted no-underline max-[860px]:inline-flex"
    >
      <UiIcon name="chevron-left" class="size-4" />
      {{ group ? t(group.descriptor.title) : backLabel }}
    </a>
    <slot />
  </div>
</template>
