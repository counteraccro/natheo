<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Liste de l'établi des écrans du compte : identité de l'utilisateur, puis Mon compte et Mes options
 */
import { useRoute } from 'vue-router';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';

defineProps<{ hidden?: boolean }>();

const { t, bootstrap } = useAdminContext();
const route = useRoute();

const entries = [
  {
    route: 'account_index',
    href: `${bootstrap.basePath}account`,
    label: t('user.account.title'),
    help: t('user.account.list_help'),
  },
  {
    route: 'account_options',
    href: `${bootstrap.basePath}account/options`,
    label: t('user.account_options.title'),
    help: t('user.account_options.summary'),
  },
];
</script>

<template>
  <section
    class="flex min-h-0 flex-col border-r border-line bg-bench"
    :class="{ 'max-[860px]:hidden': hidden }"
    aria-labelledby="atelier-account-title"
  >
    <h2 id="atelier-account-title" class="m-0 pt-4 pr-3.5 pb-2.5 pl-[18px] text-[15px] font-[650]">
      {{ t('user.account.title') }}
    </h2>
    <div class="flex items-center gap-3 pr-3.5 pb-3 pl-[18px]">
      <span
        class="grid size-10 shrink-0 place-items-center overflow-hidden rounded-full bg-primary-soft text-sm font-bold text-on-primary-soft"
        aria-hidden="true"
      >
        <img v-if="bootstrap.user.avatar" :src="bootstrap.user.avatar" alt="" class="size-full object-cover" />
        <template v-else>{{ bootstrap.user.initials }}</template>
      </span>
      <span class="min-w-0">
        <b class="block truncate text-[13.5px]">{{ bootstrap.user.name }}</b>
        <small class="block truncate text-[12.5px] text-fg-subtle">{{ bootstrap.user.role }}</small>
      </span>
    </div>
    <ul class="m-0 min-h-0 flex-1 list-none overflow-auto pt-0 pr-0 pb-3 pl-2">
      <li
        v-for="entry in entries"
        :key="entry.route"
        class="atelier-row grid-cols-[minmax(0,1fr)]"
        :aria-current="route.name === entry.route ? 'true' : undefined"
      >
        <a
          :href="entry.href"
          class="block min-w-0 text-fg no-underline after:absolute after:inset-0"
          :aria-current="route.name === entry.route ? 'page' : undefined"
        >
          <span class="block truncate text-[13.5px] font-semibold">{{ entry.label }}</span>
          <span class="mt-0.5 block truncate text-[12.5px] text-fg-subtle">{{ entry.help }}</span>
        </a>
      </li>
    </ul>
  </section>
</template>
