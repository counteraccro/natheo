<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Informations : Nathéo, serveur, base de données, extensions PHP et commandes, rapport copiable
 */
import { AdminPageHeader, UiBadge, UiButton, UiIcon, UiInput, UiSkeleton } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { COMMAND_USAGE_TONES, useSystemInformation } from '@/vue/Composables/Admin/Info/useSystemInformation';
import { usePageTitle } from '@/vue/Composables/Admin/usePageTitle';

const { t } = useAdminContext();
const screen = useSystemInformation();

usePageTitle(() => ({ title: t('info.screen.title'), icon: 'info' }));
</script>

<template>
  <AdminPageHeader :title="t('info.screen.title')" :description="t('info.screen.description')" icon="info">
    <template #actions>
      <UiButton icon="copy" :disabled="!screen.information.value" @click="screen.copyReport()">
        {{ t('info.screen.button_copy') }}
      </UiButton>
    </template>
  </AdminPageHeader>

  <div v-if="!screen.information.value" class="mt-6 rounded-lg border border-line bg-bg p-5 shadow-panel">
    <UiSkeleton :lines="6" />
  </div>
  <div v-else class="mt-6 flex flex-col gap-5">
    <div class="grid grid-cols-[repeat(auto-fit,minmax(min(340px,100%),1fr))] gap-5">
      <section
        v-for="section in screen.sections.value"
        :key="section.id"
        class="flex min-w-0 flex-col rounded-lg border border-line bg-bg shadow-panel"
        :aria-labelledby="`info-${section.id}`"
      >
        <header class="flex items-center gap-3 border-b border-line px-5 py-4">
          <UiIcon :name="section.icon" class="size-5 text-fg-muted" />
          <h2 :id="`info-${section.id}`" class="m-0 text-[16px] font-[650]">{{ section.title }}</h2>
        </header>
        <dl class="m-0 flex-1 px-5 py-1">
          <div
            v-for="row in section.rows"
            :key="row.label"
            class="grid grid-cols-[minmax(140px,42%)_minmax(0,1fr)] items-baseline gap-3 border-b border-line py-2.5 last:border-b-0 max-md:grid-cols-1 max-md:gap-0.5"
          >
            <dt class="text-[13px] text-fg-muted">{{ row.label }}</dt>
            <dd
              class="m-0 min-w-0 [overflow-wrap:anywhere]"
              :class="{ 'font-mono text-[13px]': row.mono, 'text-fg-subtle': row.muted }"
            >
              <UiBadge v-if="row.badge" :tone="row.badge">{{ row.value }}</UiBadge>
              <a
                v-else-if="row.href"
                :href="row.href"
                target="_blank"
                rel="noopener"
                class="inline-flex items-center gap-1 font-medium text-primary hover:underline"
              >
                {{ row.value }}
                <UiIcon name="external" class="size-3.5" />
                <span class="sr-only">{{ t('info.screen.new_tab') }}</span>
              </a>
              <template v-else>{{ row.value }}</template>
            </dd>
          </div>
        </dl>
        <p
          v-if="section.note"
          class="m-0 flex gap-2 rounded-b-lg border-t border-line bg-surface px-5 py-3 text-[13px] text-fg-muted"
        >
          <UiIcon name="info" class="mt-px size-4 shrink-0 text-fg-subtle" />
          <span>{{ section.note }}</span>
        </p>
      </section>
    </div>

    <section class="min-w-0 rounded-lg border border-line bg-bg shadow-panel" aria-labelledby="info-extensions">
      <header class="flex items-start gap-3 border-b border-line px-5 py-4">
        <UiIcon name="grid" class="mt-0.5 size-5 text-fg-muted" />
        <div>
          <h2 id="info-extensions" class="m-0 text-[16px] font-[650]">{{ t('info.extensions.title') }}</h2>
          <p class="m-0 mt-0.5 text-[13.5px] text-fg-muted">{{ t('info.extensions.description') }}</p>
        </div>
      </header>
      <div class="p-5">
        <div class="mb-3.5 flex flex-wrap items-center gap-3">
          <UiInput
            v-model="screen.term.value"
            type="search"
            class="max-w-[320px]"
            :aria-label="t('info.extensions.search')"
            :placeholder="t('info.extensions.search')"
          />
          <span class="text-[13px] text-fg-subtle tabular-nums" aria-live="polite">
            {{
              screen.term.value.trim()
                ? t('info.extensions.count_filtered', {
                    shown: screen.extensions.value.length,
                    total: screen.information.value.php.extensions.length,
                  })
                : t('info.extensions.count', { count: screen.information.value.php.extensions.length })
            }}
          </span>
        </div>
        <ul v-if="screen.extensions.value.length" class="m-0 flex list-none flex-wrap gap-1.5 p-0">
          <li v-for="name in screen.extensions.value" :key="name">
            <UiBadge :dot="false" class="font-mono">{{ name }}</UiBadge>
          </li>
        </ul>
        <p v-else class="m-0 text-[13px] text-fg-subtle">
          {{ t('info.extensions.empty', { term: screen.term.value.trim() }) }}
        </p>
      </div>
    </section>

    <section class="min-w-0 rounded-lg border border-line bg-bg shadow-panel" aria-labelledby="info-commands">
      <header class="flex items-start gap-3 border-b border-line px-5 py-4">
        <UiIcon name="code" class="mt-0.5 size-5 text-fg-muted" />
        <div>
          <h2 id="info-commands" class="m-0 text-[16px] font-[650]">{{ t('info.commands.title') }}</h2>
          <p class="m-0 mt-0.5 text-[13.5px] text-fg-muted">{{ t('info.commands.description') }}</p>
        </div>
      </header>
      <div class="overflow-x-auto">
        <table class="w-full border-collapse text-[14px]">
          <thead>
            <tr class="text-left text-[13px] text-fg-muted">
              <th scope="col" class="border-b border-line px-5 py-2.5 font-semibold">
                {{ t('info.commands.command') }}
              </th>
              <th scope="col" class="border-b border-line px-5 py-2.5 font-semibold">{{ t('info.commands.role') }}</th>
              <th scope="col" class="border-b border-line px-5 py-2.5 font-semibold">
                {{ t('info.commands.usage') }}
              </th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="command in screen.information.value.commands"
              :key="command.name"
              class="border-b border-line align-baseline last:border-b-0"
            >
              <td class="px-5 py-2.5 font-mono text-[13px] whitespace-nowrap">{{ command.name }}</td>
              <td class="min-w-[240px] px-5 py-2.5 text-fg-muted">{{ command.description }}</td>
              <td class="px-5 py-2.5 whitespace-nowrap">
                <UiBadge :tone="COMMAND_USAGE_TONES[command.usage]">
                  {{ t('info.commands.usage_value', { usage: command.usage }) }}
                </UiBadge>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</template>
