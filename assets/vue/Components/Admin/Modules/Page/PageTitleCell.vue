<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Titre d'une page, colonne de la liste, suivi des pastilles de son état (landing page, brouillon, validation)
 */
import { computed } from 'vue';
import { UiBadge, UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminPage } from '@/ts/Admin/Api/AdminPage.type';

const props = defineProps<{ row: Record<string, unknown>; value: unknown }>();

const { t } = useAdminContext();
const page = computed(() => props.row as unknown as AdminPage);
</script>

<template>
  <span class="flex flex-wrap items-center gap-1.5">
    <span class="font-medium text-fg">{{ value }}</span>
    <UiBadge v-if="page.landingPage" tone="primary" :dot="false">
      <UiIcon name="star" class="size-3.5" />
      {{ t('page.collection.badge_landing') }}
    </UiBadge>
    <UiBadge v-if="page.hasDraft" :dot="false">
      <UiIcon name="edit" class="size-3.5" />
      {{ t('page.collection.badge_draft') }}
    </UiBadge>
    <UiBadge v-if="page.validationStatus === 'pending'" tone="warning" :dot="false">
      <UiIcon name="hourglass" class="size-3.5" />
      {{ t('page.state.pending') }}
    </UiBadge>
    <UiBadge v-else-if="page.validationStatus === 'refused'" tone="danger" :dot="false">
      <UiIcon name="x-circle" class="size-3.5" />
      {{ t('page.state.refused') }}
    </UiBadge>
  </span>
</template>
