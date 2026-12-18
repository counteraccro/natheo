<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Récapitulatif, puis étapes de l'installation avec reprise de celle qui a échoué
 */
import { computed } from 'vue';
import { UiButton, UiIcon } from '@ui';
import InstallFooter from '@/vue/Components/Install/InstallFooter.vue';
import InstallHeading from '@/vue/Components/Install/InstallHeading.vue';
import { useInstallContext } from '@/vue/Composables/Install/useInstallContext';
import type { InstallScreen, InstallStep } from '@/ts/Install/Installation.type';

const { bootstrap, t, installation } = useInstallContext();
const { database, databaseResult, site, demo, account, steps, done, running, launched, failure, status } = installation;

const heading = computed(() => {
  if (!launched.value) {
    return {
      title: t('installation.install.title_ready'),
      lead:
        status.value?.state === 'resumable'
          ? t('installation.install.lead_resume')
          : t('installation.install.lead_ready'),
    };
  }
  return running.value
    ? { title: t('installation.install.title_running'), lead: t('installation.install.lead_running') }
    : { title: t('installation.install.title_failed'), lead: t('installation.install.lead_failed') };
});

const summary = computed<{ screen: InstallScreen; title: string; lines: string[] }[]>(() => [
  {
    screen: 'database',
    title: t('installation.step.database'),
    lines: [
      t('installation.install.summary_database', {
        server: databaseResult.value?.server ?? '',
        name: database.name,
        host: `${database.host}:${database.port}`,
      }),
    ],
  },
  {
    screen: 'site',
    title: t('installation.step.site'),
    lines: [
      site.name,
      site.address,
      bootstrap.languages[site.locale]?.name ?? site.locale,
      demo.value ? t('installation.install.summary_demo') : t('installation.install.summary_no_demo'),
    ],
  },
  { screen: 'account', title: t('installation.account.title'), lines: [account.login, account.email] },
]);

const texts = computed<Record<InstallStep, { title: string; detail: string }>>(() => ({
  configuration: {
    title: t('installation.install.configuration_title'),
    detail: t('installation.install.configuration_detail'),
  },
  schema: { title: t('installation.install.schema_title'), detail: t('installation.install.schema_detail') },
  data: { title: t('installation.install.data_title'), detail: t('installation.install.data_detail') },
  demo: { title: t('installation.install.demo_title'), detail: t('installation.install.demo_detail') },
  finish: { title: t('installation.install.finish_title'), detail: t('installation.install.finish_detail') },
}));

const rows = computed(() =>
  steps.value.map((step, index) => {
    const state =
      index < done.value ? 'done' : index > done.value ? 'waiting' : running.value ? 'running' : ('failed' as const);
    const labels = {
      done: t('installation.install.status_done'),
      waiting: t('installation.install.status_waiting'),
      running: t('installation.install.status_running'),
      failed: t('installation.install.status_failed'),
    };
    return {
      step,
      state,
      title: texts.value[step].title,
      detail: state === 'failed' && failure.value ? failure.value : texts.value[step].detail,
      label: labels[state],
    };
  })
);
</script>

<template>
  <InstallHeading v-bind="heading" :focus-key="`${launched}-${running}`" />

  <form v-if="!launched" @submit.prevent="installation.run()">
    <slot />
    <dl class="m-0 border-t border-line">
      <div
        v-for="item in summary"
        :key="item.screen"
        class="grid grid-cols-[150px_1fr_auto] items-baseline gap-3 border-b border-line py-3 max-[520px]:grid-cols-[1fr_auto]"
      >
        <dt class="font-semibold">{{ item.title }}</dt>
        <dd class="m-0 text-fg-muted [overflow-wrap:anywhere] max-[520px]:col-span-2 max-[520px]:row-start-2">
          <span v-for="(line, index) in item.lines" :key="index" class="block">{{ line }}</span>
        </dd>
        <dd class="m-0">
          <button
            type="button"
            class="cursor-pointer border-0 bg-transparent p-0 text-sm font-semibold text-primary hover:underline"
            @click="installation.open(item.screen)"
          >
            {{ t('installation.layout.button_edit') }}<span class="sr-only"> {{ item.title }}</span>
          </button>
        </dd>
      </div>
    </dl>
    <InstallFooter back class="border-t-0">
      <UiButton type="submit" variant="primary" icon="download" class="h-10">
        {{ t('installation.install.button_start') }}
      </UiButton>
    </InstallFooter>
  </form>

  <template v-else>
    <ol class="m-0 list-none border-t border-line p-0" aria-live="polite">
      <li v-for="row in rows" :key="row.step" class="flex gap-3 border-b border-line py-3">
        <UiIcon v-if="row.state === 'done'" name="check-circle" class="mt-px size-[18px] shrink-0 text-success" />
        <UiIcon
          v-else-if="row.state === 'failed'"
          name="exclamation-circle"
          class="mt-px size-[18px] shrink-0 text-danger"
        />
        <span
          v-else
          class="mt-px size-[18px] shrink-0 rounded-full border-2"
          :class="row.state === 'running' ? 'animate-spin border-primary border-r-transparent' : 'border-line-strong'"
          aria-hidden="true"
        />
        <div class="min-w-0">
          <p class="m-0" :class="row.state === 'waiting' ? 'font-medium text-fg-subtle' : 'font-semibold'">
            {{ row.title }}
          </p>
          <p class="m-0 text-sm" :class="row.state === 'failed' ? 'text-danger' : 'text-fg-muted'">{{ row.detail }}</p>
        </div>
        <span class="ml-auto text-sm whitespace-nowrap text-fg-subtle">{{ row.label }}</span>
      </li>
    </ol>
    <InstallFooter v-if="!running && failure" class="border-t-0">
      <UiButton class="h-10" @click="installation.open('database')">
        {{ t('installation.install.button_database') }}
      </UiButton>
      <UiButton variant="primary" icon="refresh" class="h-10" @click="installation.run()">
        {{ t('installation.install.button_retry') }}
      </UiButton>
    </InstallFooter>
  </template>
</template>
