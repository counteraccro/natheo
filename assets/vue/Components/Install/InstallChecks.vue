<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Vérifications du serveur, ou installation commencée ailleurs et site déjà présent
 */
import { computed } from 'vue';
import { UiAlert, UiButton, UiIcon, UiSkeleton } from '@ui';
import InstallFooter from '@/vue/Components/Install/InstallFooter.vue';
import InstallHeading from '@/vue/Components/Install/InstallHeading.vue';
import { useInstallContext } from '@/vue/Composables/Install/useInstallContext';

const { t, installation } = useInstallContext();
const { status, busy, screen } = installation;

const issues = computed(() => status.value?.checks.filter((check) => !check.valid).length ?? 0);
const blocked = computed(() => {
  switch (status.value?.state) {
    case 'started':
      return {
        title: t('installation.started.title'),
        lead: t('installation.started.lead'),
        helpTitle: t('installation.started.help_title'),
        help: t('installation.started.help'),
      };
    case 'undeclared':
      return {
        title: t('installation.undeclared.title'),
        lead: t('installation.undeclared.lead'),
        helpTitle: t('installation.undeclared.help_title'),
        help: t('installation.undeclared.help'),
      };
    default:
      return null;
  }
});
</script>

<template>
  <template v-if="blocked">
    <InstallHeading :title="blocked.title" :lead="blocked.lead" />
    <slot />
    <UiAlert variant="warning" :title="blocked.helpTitle" class="mb-6">{{ blocked.help }}</UiAlert>
  </template>
  <template v-else>
    <InstallHeading
      :title="t('installation.checks.title')"
      :lead="
        status === null
          ? t('installation.checks.loading')
          : issues > 0
            ? t('installation.checks.lead_issues', { count: issues })
            : t('installation.checks.lead_ready')
      "
    />
    <slot />
    <UiAlert v-if="status?.state === 'resumable'" variant="info" class="mb-6">
      {{ t('installation.checks.resumable') }}
    </UiAlert>
    <UiSkeleton v-if="status === null && busy" :lines="6" />
    <ul v-else-if="status" class="m-0 list-none border-t border-line p-0">
      <li v-for="check in status.checks" :key="check.name" class="flex gap-3 border-b border-line py-3">
        <UiIcon
          :name="check.valid ? 'check-circle' : 'exclamation-circle'"
          class="mt-px size-[18px] shrink-0"
          :class="check.valid ? 'text-success' : 'text-danger'"
        />
        <div class="min-w-0 [overflow-wrap:anywhere]">
          <p class="m-0 font-semibold">
            <span class="sr-only">
              {{ check.valid ? t('installation.checks.valid') : t('installation.checks.invalid') }}
            </span>
            {{ check.title }}
          </p>
          <p class="m-0 text-sm text-fg-muted">{{ check.detail }}</p>
        </div>
      </li>
    </ul>
  </template>
  <InstallFooter :class="{ 'border-t-0': !blocked }">
    <UiButton v-if="!blocked && status?.ready" variant="primary" class="h-10" @click="screen = 'database'">
      {{ t('installation.layout.button_continue') }}
    </UiButton>
    <UiButton v-else variant="primary" icon="refresh" class="h-10" :loading="busy" @click="installation.load()">
      {{ t('installation.checks.button_retry') }}
    </UiButton>
  </InstallFooter>
</template>
