<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Site installé : connexion et commandes à programmer, état de messenger:consume relu toutes les dix secondes
 */
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { UiBadge, UiButton, UiIcon } from '@ui';
import InstallHeading from '@/vue/Components/Install/InstallHeading.vue';
import { copyToClipboard } from '@/vue/Composables/Global/copyToClipboard';
import { useInstallContext } from '@/vue/Composables/Install/useInstallContext';

const WORKER_INTERVAL = 10_000;

const { locale, language, t, installation } = useInstallContext();
const { site, account, worker } = installation;
const copied = ref<string | null>(null);
let timer: number | undefined;

const workerStatus = computed(() => {
  const visits = worker.value?.visitTasks === true;
  switch (worker.value?.state) {
    case 'active':
      return { tone: 'success' as const, label: t('installation.finished.worker_active'), help: '' };
    case 'stopped': {
      const date = new Date(worker.value.lastSeenAt ?? '');
      const text = date.toLocaleString(locale.value, { dateStyle: 'short', timeStyle: 'short' });
      return {
        tone: visits ? ('neutral' as const) : ('danger' as const),
        label: t('installation.finished.worker_stopped'),
        help: [
          t('installation.finished.worker_stopped_help', { date: text }),
          visits ? t('installation.finished.worker_visits_help') : '',
        ]
          .filter(Boolean)
          .join('. '),
      };
    }
    case 'never_started':
      return {
        tone: visits ? ('neutral' as const) : ('warning' as const),
        label: t('installation.finished.worker_never'),
        help: visits ? t('installation.finished.worker_visits_help') : t('installation.finished.worker_never_help'),
      };
    default:
      return null;
  }
});

const copy = async (line: string): Promise<void> => {
  await copyToClipboard(line);
  copied.value = line;
};

const check = async (): Promise<void> => {
  await installation.loadWorker();
  if (worker.value !== null && worker.value.state !== 'active') timer = window.setTimeout(check, WORKER_INTERVAL);
};

onMounted(check);
onBeforeUnmount(() => window.clearTimeout(timer));
</script>

<template>
  <InstallHeading
    :title="t('installation.finished.title', { site: site.name })"
    :lead="t('installation.finished.lead', { email: account.email })"
  />
  <UiButton :href="language.urls.login" variant="primary" icon="login" class="h-10">
    {{ t('installation.finished.button_login') }}
  </UiButton>

  <h2 class="mt-9 mb-1 text-[16px] font-[650]">{{ t('installation.finished.commands_title') }}</h2>
  <p class="mt-0 mb-3.5 text-fg-muted">{{ t('installation.finished.commands_lead') }}</p>
  <ul class="m-0 list-none border-t border-line p-0">
    <li v-for="command in language.commands" :key="command.line" class="border-b border-line py-3">
      <div class="flex gap-3 text-sm">
        <p class="m-0 text-fg-muted">{{ command.description }}</p>
        <span class="ml-auto whitespace-nowrap text-fg-subtle">
          {{
            command.usage === 'worker'
              ? t('installation.finished.usage_worker')
              : t('installation.finished.usage_schedule')
          }}
        </span>
      </div>
      <div class="mt-1.5 flex items-center justify-between gap-2 rounded-md bg-code py-1 pr-1 pl-3 text-on-code">
        <code class="font-mono text-[13px] [overflow-wrap:anywhere]">{{ command.line }}</code>
        <button
          type="button"
          class="ui-ring grid size-[30px] shrink-0 cursor-pointer place-items-center rounded-[6px] border-0 bg-transparent text-on-code-muted hover:bg-code-raised hover:text-on-code"
          :aria-label="
            copied === command.line ? t('installation.finished.copied') : t('installation.finished.button_copy')
          "
          @click="copy(command.line)"
        >
          <UiIcon :name="copied === command.line ? 'check' : 'copy'" class="size-[18px]" />
        </button>
      </div>
      <p
        v-if="command.usage === 'worker' && workerStatus"
        class="m-0 mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm"
        role="status"
      >
        <UiBadge :tone="workerStatus.tone">{{ workerStatus.label }}</UiBadge>
        <span class="text-fg-muted">{{ workerStatus.help }}</span>
      </p>
    </li>
  </ul>
</template>
