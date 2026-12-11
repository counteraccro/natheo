<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Colonne d'identité de la liste des utilisateurs : avatar ou initiales, login et nom
 */
import { computed } from 'vue';
import { UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminUser } from '@/ts/Admin/Api/AdminUser.type';

const props = defineProps<{ row: AdminUser }>();

const { t } = useAdminContext();
const name = computed(() => [props.row.firstname, props.row.lastname].filter(Boolean).join(' '));
const initials = computed(() =>
  (name.value || props.row.login)
    .split(/[\s.-]+/)
    .filter(Boolean)
    .map((word) => word[0])
    .join('')
    .slice(0, 2)
    .toUpperCase()
);
</script>

<template>
  <span class="flex min-w-0 items-center gap-2.5">
    <span
      class="grid size-8 shrink-0 place-items-center overflow-hidden rounded-full text-xs font-bold"
      :class="row.anonymous ? 'bg-surface text-fg-subtle' : 'bg-primary-soft text-on-primary-soft'"
      aria-hidden="true"
    >
      <UiIcon v-if="row.anonymous" name="user" class="size-4" />
      <img v-else-if="row.avatar" :src="row.avatar" alt="" class="size-full object-cover" />
      <template v-else>{{ initials }}</template>
    </span>
    <span class="min-w-0">
      <span class="block truncate font-[650] text-fg">{{ row.login }}</span>
      <span class="block truncate text-[12.5px] text-fg-subtle">
        {{ name || (row.anonymous ? t('user.collection.anonymous_name') : t('user.collection.no_name')) }}
      </span>
    </span>
  </span>
</template>
