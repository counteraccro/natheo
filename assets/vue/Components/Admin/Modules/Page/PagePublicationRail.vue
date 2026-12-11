<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Parcours de publication d'une page dans l'en-tête de l'éditeur : brouillon, validation, en ligne
 */
import { computed } from 'vue';
import { UiBadge, UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminPageItem } from '@/ts/Admin/Api/AdminPage.type';

const props = defineProps<{ page: AdminPageItem }>();

const { t } = useAdminContext();

type Step = 'draft' | 'review' | 'live';

const steps = computed<{ id: Step; label: string }[]>(() => {
  const review = props.page.validationStatus !== 'none' || props.page.can.submit;
  return [
    { id: 'draft', label: t('page.rail.draft') },
    ...(review
      ? [
          {
            id: 'review' as Step,
            label: props.page.validationStatus === 'refused' ? t('page.state.refused') : t('page.rail.review'),
          },
        ]
      : []),
    { id: 'live', label: t('page.rail.live') },
  ];
});
const now = computed<Step>(() => {
  if (props.page.validationStatus !== 'none') return 'review';
  return props.page.status === 'publish' ? 'live' : 'draft';
});
const done = (step: Step): boolean => {
  const order = steps.value.map((item) => item.id);
  return order.indexOf(step) < order.indexOf(now.value);
};
</script>

<template>
  <UiBadge v-if="page.status === 'archived'" :dot="false">
    <UiIcon name="archive" class="size-3.5" />{{ t('page.state.archived') }}
  </UiBadge>
  <ol v-else class="m-0 flex list-none flex-wrap items-center gap-1 p-0 text-sm" :aria-label="t('page.rail.label')">
    <li
      v-for="(step, index) in steps"
      :key="step.id"
      class="flex items-center gap-1.5"
      :aria-current="step.id === now ? 'step' : undefined"
    >
      <span v-if="index > 0" class="h-px w-5 bg-line-strong" aria-hidden="true"></span>
      <span
        class="inline-flex size-5 items-center justify-center rounded-full border"
        :class="
          step.id === now
            ? page.validationStatus === 'refused'
              ? 'border-danger bg-danger-soft text-danger'
              : 'border-primary bg-primary-soft text-primary'
            : done(step.id)
              ? 'border-success bg-success-soft text-success'
              : 'border-line-strong text-fg-subtle'
        "
      >
        <UiIcon v-if="done(step.id)" name="check" class="size-3" />
        <span v-else class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>
      </span>
      <span :class="step.id === now ? 'font-[650] text-fg' : 'text-fg-muted'">{{ step.label }}</span>
    </li>
    <li v-if="page.status === 'publish' && page.hasDraft" class="ml-2">
      <UiBadge :dot="false"><UiIcon name="edit" class="size-3.5" />{{ t('page.collection.badge_draft') }}</UiBadge>
    </li>
    <li v-if="page.disabled" class="ml-1">
      <UiBadge :dot="false"><UiIcon name="ban" class="size-3.5" />{{ t('page.rail.disabled') }}</UiBadge>
    </li>
  </ol>
</template>
