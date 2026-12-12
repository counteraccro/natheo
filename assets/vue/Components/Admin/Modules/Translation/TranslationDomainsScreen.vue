<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Liste des domaines de traduction : avancement de chaque langue et modifications, lien vers l'édition
 */
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { AdminPageHeader, UiBadge, UiSkeleton } from '@ui';
import TranslationDomainFilters from '@admin/Modules/Translation/TranslationDomainFilters.vue';
import TranslationDomainProgress from '@admin/Modules/Translation/TranslationDomainProgress.vue';
import { useTranslationDomains } from '@/vue/Composables/Admin/Translation/useTranslationDomains';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { usePageTitle } from '@/vue/Composables/Admin/usePageTitle';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { AdminTranslationDomain } from '@/ts/Admin/Api/AdminTranslation.type';

const { t, bootstrap } = useAdminContext();
const state = useTranslationDomains();
const { loading, visible } = state;

const sum = (domain: AdminTranslationDomain, field: 'overridden' | 'orphan'): number =>
  domain.locales.reduce((total, statistic) => total + statistic[field], 0);
const languages = computed(() => bootstrap.locales.map((code) => ({ code, name: localeName(code, bootstrap.locale) })));

usePageTitle(() => ({ title: t('translation.domains.title'), icon: 'language' }));
</script>

<template>
  <AdminPageHeader
    :title="t('translation.domains.title')"
    :description="t('translation.domains.description')"
    icon="language"
  />
  <section class="min-w-0 rounded-lg border border-line bg-bg shadow-panel" :aria-label="t('translation.domains.list')">
    <div class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3.5">
      <TranslationDomainFilters :state="state" />
      <span class="ml-auto text-[13px] text-fg-subtle tabular-nums">
        {{ t('translation.domains.count', { count: visible.length }) }}
      </span>
    </div>
    <div v-if="loading" class="p-5"><UiSkeleton :lines="8" /></div>
    <p v-else-if="visible.length === 0" class="m-0 px-5 py-8 text-center text-fg-muted">
      {{ t('translation.domains.empty') }}
    </p>
    <table v-else class="w-full border-collapse text-sm">
      <thead>
        <tr class="text-left text-xs font-semibold text-fg-subtle">
          <th scope="col" class="border-b border-line px-5 py-2.5">{{ t('translation.domains.column_domain') }}</th>
          <th
            v-for="language in languages"
            :key="language.code"
            scope="col"
            class="w-[170px] border-b border-line px-3 py-2.5 max-[860px]:hidden"
          >
            {{ language.name }}
          </th>
          <th scope="col" class="border-b border-line px-5 py-2.5">{{ t('translation.domains.column_changes') }}</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="domain in visible" :key="domain.domain" class="hover:bg-surface">
          <td class="border-b border-line px-5 py-3">
            <RouterLink
              :to="{ name: 'translation_edit', params: { domain: domain.domain } }"
              class="font-mono text-[12.5px] font-[650] text-fg no-underline hover:text-primary hover:underline"
            >
              {{ domain.domain }}
            </RouterLink>
          </td>
          <td
            v-for="statistic in domain.locales"
            :key="statistic.locale"
            class="border-b border-line px-3 py-3 max-[860px]:hidden"
          >
            <TranslationDomainProgress :statistic="statistic" />
          </td>
          <td class="border-b border-line px-5 py-3 text-fg-muted tabular-nums">
            <span class="inline-flex flex-wrap items-center gap-1.5">
              <template v-if="sum(domain, 'overridden') > 0">
                {{ t('translation.domains.changes_count', { count: sum(domain, 'overridden') }) }}
              </template>
              <UiBadge v-if="sum(domain, 'orphan') > 0" tone="danger" :dot="false">
                {{ t('translation.domains.orphan_count', { count: sum(domain, 'orphan') }) }}
              </UiBadge>
              <template v-if="sum(domain, 'overridden') + sum(domain, 'orphan') === 0">
                {{ t('translation.domains.changes_none') }}
              </template>
            </span>
          </td>
        </tr>
      </tbody>
    </table>
  </section>
</template>
