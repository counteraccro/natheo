<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écran des options système : catégories à gauche, options de la catégorie ouverte, état de l'enregistrement et
 * boutons à droite
 */
import { AdminPageHeader, UiButton, UiIcon, UiSkeleton } from '@ui';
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
  <AdminPageHeader
    :title="t('option_system.screen.title')"
    :description="t('option_system.screen.description')"
    icon="sliders"
  />
  <div
    class="grid grid-cols-[232px_minmax(0,1fr)_280px] items-start gap-5 max-[1280px]:grid-cols-[220px_minmax(0,1fr)] max-[860px]:grid-cols-1"
  >
    <nav
      class="sticky top-5 grid gap-px max-[1280px]:row-span-2 max-[860px]:static max-[860px]:flex max-[860px]:overflow-x-auto"
      :aria-label="t('option_system.screen.categories')"
    >
      <a
        v-for="item in categories"
        :key="item.id"
        :href="`?category=${item.id}`"
        class="flex min-h-9 items-center gap-2.5 rounded-md px-2.5 py-1.5 font-medium whitespace-nowrap text-fg-muted no-underline hover:bg-bg hover:text-fg aria-[current=page]:bg-bg aria-[current=page]:font-[650] aria-[current=page]:text-fg aria-[current=page]:shadow-[inset_2px_0_0_var(--color-primary),0_0_0_1px_var(--color-line)]"
        :aria-current="item.id === category?.id ? 'page' : undefined"
        @click.prevent="state.open(item.id)"
      >
        <UiIcon :name="item.icon as IconName" class="size-4" :class="{ 'text-primary': item.id === category?.id }" />
        <span class="flex-1">{{ item.title }}</span>
        <template v-if="item.id === category?.id && changed.length > 0">
          <span class="size-2 rounded-full bg-warning" aria-hidden="true" />
          <span class="sr-only">{{ t('option_system.screen.modified') }}</span>
        </template>
      </a>
    </nav>

    <section
      class="min-w-0 rounded-lg border border-line bg-bg shadow-panel max-[1280px]:col-start-2 max-[860px]:col-start-1"
      aria-labelledby="system-option-category"
    >
      <template v-if="state.loading.value">
        <div class="p-5"><UiSkeleton :lines="6" /></div>
      </template>
      <template v-else-if="category">
        <div class="flex items-start gap-3 border-b border-line px-5 py-4">
          <span class="grid size-8 shrink-0 place-items-center rounded-md bg-primary-soft text-on-primary-soft">
            <UiIcon :name="category.icon as IconName" class="size-4" />
          </span>
          <div>
            <h2 id="system-option-category" class="m-0 text-[15px] font-[650]">{{ category.title }}</h2>
            <p class="m-0 mt-0.5 text-[13px] text-fg-subtle">{{ category.description }}</p>
          </div>
        </div>
        <div class="p-5">
          <SystemOptionList :state="state" />
        </div>
      </template>
    </section>

    <aside
      class="sticky top-5 max-[1280px]:static max-[1280px]:col-start-2 max-[1280px]:row-start-1 max-[860px]:col-start-1 max-[860px]:row-auto"
    >
      <section class="flex flex-col gap-3 rounded-lg border border-line bg-bg p-4 shadow-panel">
        <template v-if="hasForm">
          <p class="m-0 flex items-center gap-2 text-[13px] font-medium text-fg-muted" role="status">
            <span class="size-2 rounded-full" :class="changed.length > 0 ? 'bg-warning' : 'bg-success'" />
            {{
              changed.length > 0
                ? t('option_system.screen.state_dirty', { count: changed.length })
                : t('option_system.screen.state_saved')
            }}
          </p>
          <div class="flex flex-col gap-2 max-[1280px]:flex-row">
            <UiButton
              icon="check"
              size="sm"
              :loading="saving"
              :disabled="changed.length === 0 || saving"
              @click="state.save()"
            >
              {{ t('option_system.screen.save') }}
            </UiButton>
            <UiButton
              variant="secondary"
              size="sm"
              icon="undo"
              :disabled="changed.length === 0 || saving"
              @click="state.reset()"
            >
              {{ t('option_system.screen.reset') }}
            </UiButton>
          </div>
        </template>
        <p v-else class="m-0 flex items-start gap-2 text-[13px] text-fg-muted">
          <UiIcon name="check-circle" class="mt-px size-4 text-success" />
          {{ t('option_system.screen.instant') }}
        </p>
      </section>
    </aside>
  </div>
</template>
