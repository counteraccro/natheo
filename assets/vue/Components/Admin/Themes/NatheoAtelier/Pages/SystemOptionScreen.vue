<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rendu Natheo-Atelier des options système : catégories dans la liste de l'établi, options de la catégorie ouverte
 * et boutons dans le volet
 */
import { UiButton, UiIcon, UiSkeleton } from '@ui';
import SystemOptionList from '@admin/Modules/SystemOption/SystemOptionList.vue';
import { useSystemOptions } from '@/vue/Composables/Admin/Option/useSystemOptions';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { usePageTitle } from '@/vue/Composables/Admin/usePageTitle';
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';

const { t } = useAdminContext();
const state = useSystemOptions();
const { categories, category, changed, hasForm, saving } = state;

usePageTitle(() => ({ title: t('option_system.screen.title'), icon: 'sliders' }));
</script>

<template>
  <section
    class="flex min-h-0 flex-col border-r border-line bg-bench max-[860px]:hidden"
    aria-labelledby="atelier-system-option-title"
  >
    <h2 id="atelier-system-option-title" class="m-0 pt-4 pr-3.5 pb-2.5 pl-[18px] text-[15px] font-[650]">
      {{ t('option_system.screen.title') }}
    </h2>
    <ul
      class="m-0 min-h-0 flex-1 list-none overflow-auto pt-0 pr-0 pb-3 pl-2"
      :aria-label="t('option_system.screen.categories')"
    >
      <li
        v-for="item in categories"
        :key="item.id"
        class="atelier-row grid-cols-[auto_minmax(0,1fr)] items-start gap-2.5"
        :aria-current="item.id === category?.id ? 'true' : undefined"
      >
        <UiIcon
          :name="item.icon as IconName"
          class="mt-px size-4"
          :class="item.id === category?.id ? 'text-primary' : 'text-fg-subtle'"
        />
        <a
          :href="`?category=${item.id}`"
          class="block min-w-0 text-fg no-underline after:absolute after:inset-0"
          :aria-current="item.id === category?.id ? 'page' : undefined"
          @click.prevent="state.open(item.id)"
        >
          <span class="flex items-center gap-2 text-[13.5px] font-semibold">
            <span class="truncate">{{ item.title }}</span>
            <template v-if="item.id === category?.id && changed.length > 0">
              <span class="size-2 shrink-0 rounded-full bg-warning" aria-hidden="true" />
              <span class="sr-only">{{ t('option_system.screen.modified') }}</span>
            </template>
          </span>
          <span class="mt-0.5 block truncate text-[12.5px] text-fg-subtle">{{ item.description }}</span>
        </a>
      </li>
    </ul>
  </section>
  <div class="min-h-0 min-w-0 overflow-auto bg-bg">
    <div class="max-w-[760px] px-10 pt-[26px] pb-10 max-md:p-5">
      <template v-if="state.loading.value">
        <UiSkeleton :lines="6" />
      </template>
      <template v-else-if="category">
        <div class="flex flex-wrap items-start justify-between gap-4 pb-5">
          <div>
            <h1 class="m-0 text-[22px] leading-tight font-[650] tracking-[-0.01em]">{{ category.title }}</h1>
            <p class="m-0 mt-1.5 max-w-[60ch] text-fg-muted">{{ category.description }}</p>
          </div>
          <div v-if="hasForm" class="flex items-center gap-2">
            <span class="flex items-center gap-1.5 text-[13px] text-fg-muted" role="status">
              <span class="size-2 rounded-full" :class="changed.length > 0 ? 'bg-warning' : 'bg-success'" />
              {{
                changed.length > 0
                  ? t('option_system.screen.state_dirty_short', { count: changed.length })
                  : t('option_system.screen.state_saved_short')
              }}
            </span>
            <UiButton variant="secondary" size="sm" :disabled="changed.length === 0 || saving" @click="state.reset()">
              {{ t('option_system.screen.reset_short') }}
            </UiButton>
            <UiButton
              icon="check"
              size="sm"
              :loading="saving"
              :disabled="changed.length === 0 || saving"
              @click="state.save()"
            >
              {{ t('option_system.screen.save') }}
            </UiButton>
          </div>
        </div>
        <div class="border-t border-line pt-[22px]">
          <SystemOptionList :state="state" />
        </div>
      </template>
    </div>
  </div>
</template>
