<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écran des résultats de la recherche globale : champ, pastilles des types, trois résultats par type ou résultats
 * paginés du type choisi
 */
import { computed, onBeforeUnmount, watchEffect } from 'vue';
import { UiHighlight, UiIcon } from '@ui';
import SearchField from '@admin/Modules/GlobalSearch/SearchField.vue';
import SearchTypeChips from '@admin/Modules/GlobalSearch/SearchTypeChips.vue';
import SearchResultLead from '@admin/Modules/GlobalSearch/SearchResultLead.vue';
import SearchResultLink from '@admin/Modules/GlobalSearch/SearchResultLink.vue';
import SearchEmpty from '@admin/Modules/GlobalSearch/SearchEmpty.vue';
import SearchPager from '@admin/Modules/GlobalSearch/SearchPager.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useGlobalSearch, type SearchGroup } from '@/vue/Composables/Admin/Search/useGlobalSearch';
import { formatRelative } from '@/vue/Composables/Admin/Screen/screenFormat';

const { t, page, bootstrap } = useAdminContext();
const search = useGlobalSearch();

const current = { title: t('global_search.screen.title'), icon: 'search' as const };
watchEffect(() => (page.value = current));
onBeforeUnmount(() => {
  if (page.value === current) page.value = null;
});

/** Groupes affichés : un par type dans la vue « Tout », le type choisi sinon */
const shown = computed<SearchGroup[]>(() => {
  const type = search.type.value;
  if (type === null) return search.hits.value;
  const group = search.hits.value.find((hit) => hit.view.type === type);
  return group ? [{ ...group, items: search.list.value }] : [];
});
const when = (iso: string | null) => formatRelative(iso, bootstrap.locale);
</script>

<template>
  <div class="max-w-[920px]">
    <div class="mt-1 mb-[18px]">
      <h1 class="sr-only">{{ t('global_search.screen.title') }}</h1>
      <SearchField :term="search.term.value" @submit="search.submit" />
      <p
        v-if="!search.tooShort.value && search.total.value"
        class="mx-0.5 mt-2.5 mb-0 text-fg-muted"
        aria-live="polite"
      >
        {{ t('global_search.screen.total', { count: search.total.value, term: search.term.value }) }}
      </p>
    </div>

    <SearchTypeChips v-if="search.total.value" :search="search" class="mb-[18px]" />

    <section
      v-if="search.tooShort.value || (!search.loading.value && !search.total.value)"
      class="rounded-lg border border-line bg-bg shadow-panel"
    >
      <SearchEmpty :term="search.term.value" :too-short="search.tooShort.value" />
    </section>

    <div v-else class="grid gap-3.5" :aria-busy="search.loading.value || undefined">
      <section
        v-for="group in shown"
        :key="group.view.type"
        class="rounded-lg border border-line bg-bg shadow-panel"
        :aria-labelledby="`search-group-${group.view.type}`"
      >
        <header class="flex items-center gap-2.5 pt-3 pr-4 pb-1.5 pl-5">
          <h2
            :id="`search-group-${group.view.type}`"
            class="m-0 flex items-center gap-2 text-sm font-[650] text-fg-muted"
          >
            <UiIcon
              v-if="search.iconOf(group.view.type)"
              :path="search.iconOf(group.view.type)"
              class="size-4 text-fg-subtle"
            />
            {{ t(group.view.label) }}
            <span class="font-medium text-fg-subtle tabular-nums">{{ group.total }}</span>
          </h2>
          <button
            v-if="search.type.value === null && group.total > group.items.length"
            type="button"
            class="ui-ring ml-auto inline-flex cursor-pointer items-center gap-0.5 rounded-sm border-0 bg-transparent px-1.5 py-1 text-sm font-semibold text-primary hover:bg-primary-soft"
            @click="search.setType(group.view.type)"
          >
            {{ t(group.view.more, { count: group.total }) }}
            <UiIcon name="chevron-right" class="size-4" />
          </button>
        </header>
        <ul class="m-0 list-none p-0 pb-1.5">
          <li
            v-for="result in group.items"
            :key="result.id"
            class="search-row relative mx-1.5 grid grid-cols-[40px_minmax(0,1fr)_auto_32px] items-center gap-3.5 rounded-[9px] py-[9px] pr-2.5 pl-3.5 hover:bg-surface max-md:grid-cols-[40px_minmax(0,1fr)_32px]"
          >
            <SearchResultLead :result="result" :icon="search.iconOf(result.type)" />
            <div class="min-w-0">
              <SearchResultLink
                :to="search.linkOf(result)"
                class="block truncate font-[650] text-fg no-underline after:absolute after:inset-0 after:rounded-[9px] focus-visible:outline-none"
              >
                <UiHighlight :text="result.title" :term="search.term.value" />
              </SearchResultLink>
              <p v-if="result.excerpts[0]" class="m-0 mt-0.5 line-clamp-2 text-sm text-fg-muted">
                <UiHighlight :text="result.excerpts[0]" :term="search.term.value" />
              </p>
            </div>
            <p class="m-0 grid justify-items-end gap-px text-[12.5px] whitespace-nowrap text-fg-subtle max-md:hidden">
              <span v-if="result.updatedAt">{{ when(result.updatedAt) }}</span>
              <span v-if="result.author">{{ result.author.login }}</span>
            </p>
            <a
              v-if="result.publicUrl"
              :href="result.publicUrl"
              target="_blank"
              rel="noopener"
              class="ui-ring relative z-10 grid size-8 place-items-center rounded-md text-fg-muted hover:bg-bg hover:text-fg"
              :aria-label="t('global_search.screen.public_label', { title: result.title })"
              :title="t('global_search.screen.public')"
            >
              <UiIcon name="external" class="size-4" />
            </a>
            <span v-else />
          </li>
        </ul>
        <SearchPager v-if="search.type.value !== null" :search="search" />
      </section>
      <p v-if="search.type.value === null && search.missesText.value" class="mx-1 mt-1 mb-0 text-sm text-fg-subtle">
        {{ t('global_search.screen.empty_types', { types: search.missesText.value }) }}
      </p>
    </div>
  </div>
</template>

<style scoped>
.search-row:has(a:focus-visible) {
  outline: 2px solid var(--focus);
  outline-offset: -2px;
}
</style>
