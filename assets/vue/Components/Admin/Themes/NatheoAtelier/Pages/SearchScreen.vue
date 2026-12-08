<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rendu Natheo-Atelier de la recherche globale : résultats dans la liste de l'établi, aperçu du résultat choisi dans
 * le volet ; sur écran étroit, la liste et le volet s'affichent l'un après l'autre
 */
import { computed, onBeforeUnmount, ref, shallowRef, watchEffect } from 'vue';
import { UiButton, UiHighlight, UiIcon } from '@ui';
import SearchField from '@admin/Modules/GlobalSearch/SearchField.vue';
import SearchTypeChips from '@admin/Modules/GlobalSearch/SearchTypeChips.vue';
import SearchResultLink from '@admin/Modules/GlobalSearch/SearchResultLink.vue';
import SearchEmpty from '@admin/Modules/GlobalSearch/SearchEmpty.vue';
import SearchPager from '@admin/Modules/GlobalSearch/SearchPager.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useGlobalSearch } from '@/vue/Composables/Admin/Search/useGlobalSearch';
import { formatRelative } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { AdminSearchResult } from '@/ts/Admin/Api/AdminSearchResult.type';

const { t, page, bootstrap } = useAdminContext();
const search = useGlobalSearch();

const current = { title: t('global_search.screen.title'), icon: 'search' as const };
watchEffect(() => (page.value = current));
onBeforeUnmount(() => {
  if (page.value === current) page.value = null;
});

const keyOf = (result: AdminSearchResult): string => `${result.type}:${result.id}`;
const picked = ref<string | null>(null);
const paneOpen = shallowRef(false);
const selected = computed(() => {
  const results = search.shown.value.flatMap((group) => group.items);
  return results.find((result) => keyOf(result) === picked.value) ?? results[0] ?? null;
});
const pick = (result: AdminSearchResult): void => {
  picked.value = keyOf(result);
  paneOpen.value = true;
};
const line = (result: AdminSearchResult): string =>
  [result.author?.login, formatRelative(result.updatedAt, bootstrap.locale)].filter(Boolean).join(' · ');
</script>

<template>
  <section
    class="flex min-h-0 flex-col border-r border-line bg-bench"
    :class="{ 'max-[860px]:hidden': paneOpen }"
    aria-labelledby="atelier-search-title"
  >
    <div class="flex items-center gap-2 pt-4 pr-3.5 pb-2.5 pl-[18px]">
      <h1 id="atelier-search-title" class="m-0 flex-1 text-[15px] font-[650]">
        {{ t('global_search.screen.title') }}
        <span v-if="search.total.value" class="font-medium text-fg-subtle">{{ search.total.value }}</span>
      </h1>
    </div>
    <div class="grid gap-2.5 pr-3.5 pb-2.5 pl-[18px]">
      <SearchField :term="search.term.value" compact @submit="search.submit" />
      <SearchTypeChips v-if="search.total.value" :search="search" compact />
    </div>

    <SearchEmpty
      v-if="search.tooShort.value || (!search.loading.value && !search.total.value)"
      :term="search.term.value"
      :too-short="search.tooShort.value"
      compact
    />
    <ul
      v-else
      class="m-0 min-h-0 flex-1 list-none overflow-auto pt-0 pr-0 pb-3 pl-2"
      :aria-busy="search.loading.value || undefined"
      :aria-label="t('global_search.screen.results')"
    >
      <template v-for="group in search.shown.value" :key="group.view.type">
        <li class="flex items-center gap-[7px] pt-3.5 pr-3.5 pb-1.5 pl-3 text-[12.5px] font-[650] text-fg-subtle">
          <UiIcon v-if="search.iconOf(group.view.type)" :path="search.iconOf(group.view.type)" class="size-4" />
          {{ t(group.view.label) }}
          <span class="font-medium">{{ group.total }}</span>
        </li>
        <li
          v-for="result in group.items"
          :key="keyOf(result)"
          class="atelier-row grid-cols-[minmax(0,1fr)]"
          :aria-current="selected && keyOf(result) === keyOf(selected) ? 'true' : undefined"
        >
          <a
            href="#"
            class="block min-w-0 text-fg no-underline after:absolute after:inset-0"
            @click.prevent="pick(result)"
          >
            <strong class="block truncate font-semibold"
              ><UiHighlight :text="result.title" :term="search.term.value"
            /></strong>
            <span v-if="result.excerpts[0]" class="mt-0.5 line-clamp-2 text-[12.5px] font-medium text-fg-muted">
              <UiHighlight :text="result.excerpts[0]" :term="search.term.value" />
            </span>
          </a>
        </li>
        <li v-if="search.type.value === null && group.total > group.items.length">
          <button
            type="button"
            class="ui-ring mt-0.5 ml-3 cursor-pointer rounded-xs border-0 bg-transparent px-0 py-1 text-[12.5px] font-semibold text-primary hover:underline"
            @click="search.setType(group.view.type)"
          >
            {{ t(group.view.more, { count: group.total }) }}
          </button>
        </li>
      </template>
    </ul>
    <SearchPager v-if="search.type.value !== null" :search="search" />
    <p
      v-if="search.type.value === null && search.missesText.value && search.total.value"
      class="m-0 border-t border-line px-[18px] pt-2.5 pb-3 text-[12.5px] text-fg-subtle"
    >
      {{ t('global_search.screen.empty_types', { types: search.missesText.value }) }}
    </p>
  </section>

  <div class="min-h-0 min-w-0 overflow-auto bg-bg" :class="{ 'max-[860px]:hidden': !paneOpen }" aria-live="polite">
    <p v-if="!selected" class="m-0 px-10 pt-10 text-fg-subtle">{{ t('global_search.screen.pane_empty') }}</p>
    <article v-else class="max-w-[720px] px-10 pt-7 pb-16 max-md:px-5">
      <button
        type="button"
        class="ui-ring mb-3 hidden cursor-pointer items-center gap-1.5 rounded-xs border-0 bg-transparent p-0 font-semibold text-fg-muted max-[860px]:inline-flex"
        @click="paneOpen = false"
      >
        <UiIcon name="chevron-left" class="size-4" />
        {{ t('global_search.screen.results') }}
      </button>
      <img
        v-if="selected.image"
        :src="selected.image"
        alt=""
        class="mb-[22px] block max-h-[260px] w-full rounded-xl object-cover"
      />
      <p class="m-0 mb-1.5 flex items-center gap-1.5 text-sm font-semibold text-fg-subtle">
        <UiIcon v-if="search.iconOf(selected.type)" :path="search.iconOf(selected.type)" class="size-4" />
        {{ t(search.viewOf(selected.type).label) }}
      </p>
      <h2 class="m-0 text-2xl leading-tight font-bold tracking-[-0.015em]">
        <UiHighlight :text="selected.title" :term="search.term.value" />
      </h2>
      <p v-if="line(selected)" class="mt-1.5 mb-5 text-sm text-fg-subtle">{{ line(selected) }}</p>
      <blockquote
        v-for="(excerpt, index) in selected.excerpts"
        :key="index"
        class="m-0 mb-2.5 rounded-r-lg border-l-[3px] border-line-strong bg-surface px-3.5 py-2.5 leading-normal text-fg-muted"
      >
        <UiHighlight :text="excerpt" :term="search.term.value" />
      </blockquote>
      <div class="mt-[22px] flex flex-wrap gap-2">
        <SearchResultLink
          :to="search.linkOf(selected)"
          class="ui-ring inline-flex h-8 items-center gap-1.5 rounded-md border border-transparent bg-primary px-3 text-sm font-semibold text-on-primary no-underline hover:bg-primary-hover"
        >
          {{ t('global_search.screen.open') }}
        </SearchResultLink>
        <UiButton v-if="selected.publicUrl" size="sm" icon="external" :href="selected.publicUrl">
          {{ t('global_search.screen.public') }}
        </UiButton>
      </div>
    </article>
  </div>
</template>
