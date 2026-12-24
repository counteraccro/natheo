<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rendu Natheo-Atelier des traductions : domaines dans la liste de l'établi, édition du domaine ouvert dans le volet
 */
import { computed } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import TranslationDomainFilters from '@admin/Modules/Translation/TranslationDomainFilters.vue';
import TranslationAtelierEditor from '@admin/Themes/NatheoAtelier/Pages/TranslationAtelierEditor.vue';
import { useTranslationDomains } from '@/vue/Composables/Admin/Translation/useTranslationDomains';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { usePageTitle } from '@/vue/Composables/Admin/usePageTitle';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { AdminTranslationDomain } from '@/ts/Admin/Api/AdminTranslation.type';

const { t, bootstrap } = useAdminContext();
const route = useRoute();
const state = useTranslationDomains();
const { visible } = state;
const current = computed(() => (typeof route.params.domain === 'string' ? route.params.domain : ''));

const untranslated = (domain: AdminTranslationDomain) =>
  domain.locales.filter((statistic) => statistic.untranslated > 0);
const changes = (domain: AdminTranslationDomain): number =>
  domain.locales.reduce((total, statistic) => total + statistic.overridden + statistic.orphan, 0);

usePageTitle(() => ({ title: current.value || t('translation.domains.title'), icon: 'language' }));
</script>

<template>
  <section
    class="flex min-h-0 flex-col border-r border-line bg-bench"
    :class="{ 'max-[860px]:hidden': current !== '' }"
    aria-labelledby="atelier-translation-title"
  >
    <h2
      id="atelier-translation-title"
      class="m-0 flex items-center gap-2 pt-4 pr-3.5 pb-2.5 pl-[18px] text-[15px] font-[650]"
    >
      {{ t('translation.domains.title') }}
      <span class="text-[13px] font-medium text-fg-subtle tabular-nums">{{ visible.length }}</span>
    </h2>
    <div class="flex flex-wrap gap-2 px-3.5 pb-3 pl-[18px]">
      <TranslationDomainFilters :state="state" />
    </div>
    <ul
      class="m-0 min-h-0 flex-1 list-none overflow-auto pt-0 pr-0 pb-3 pl-2"
      :aria-label="t('translation.domains.list')"
    >
      <li
        v-for="domain in visible"
        :key="domain.domain"
        class="atelier-row grid-cols-[minmax(0,1fr)] gap-1"
        :aria-current="domain.domain === current ? 'true' : undefined"
      >
        <RouterLink
          :to="{ name: 'translation_edit', params: { domain: domain.domain } }"
          class="block min-w-0 text-fg no-underline after:absolute after:inset-0"
          :aria-current="domain.domain === current ? 'page' : undefined"
        >
          <span class="block truncate font-mono text-[13px] font-[650]">{{ domain.domain }}</span>
          <span class="mt-1 flex flex-wrap gap-x-2.5 gap-y-1 text-xs text-fg-subtle">
            <template v-if="untranslated(domain).length > 0">
              <span v-for="statistic in untranslated(domain)" :key="statistic.locale" class="font-[650] text-warning">
                {{
                  t('translation.progress.untranslated_locale', {
                    count: statistic.untranslated,
                    language: localeName(statistic.locale, bootstrap.locale),
                  })
                }}
              </span>
            </template>
            <span v-else>{{ t('translation.progress.complete_short', { count: domain.locales[0]?.total ?? 0 }) }}</span>
            <span v-if="changes(domain) > 0">{{
              t('translation.domains.changes_short', { count: changes(domain) })
            }}</span>
          </span>
        </RouterLink>
      </li>
    </ul>
  </section>
  <div class="min-h-0 min-w-0 overflow-auto bg-bg" :class="{ 'max-[860px]:hidden': current === '' }">
    <TranslationAtelierEditor v-if="current !== ''" :key="current" />
    <div v-else class="grid h-full place-items-center p-10 text-fg-muted">
      <p class="m-0">{{ t('translation.edit.pane_empty') }}</p>
    </div>
  </div>
</template>
