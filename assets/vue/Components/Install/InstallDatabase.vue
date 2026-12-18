<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Accès à la base de données et test de connexion
 */
import { computed } from 'vue';
import { UiAlert, UiButton, UiField, UiForm, UiInput, UiPasswordInput, UiSegmentedControl } from '@ui';
import InstallFooter from '@/vue/Components/Install/InstallFooter.vue';
import InstallHeading from '@/vue/Components/Install/InstallHeading.vue';
import { useInstallContext } from '@/vue/Composables/Install/useInstallContext';
import type { InstallDatabaseServer } from '@/ts/Install/Installation.type';

const { t, installation } = useInstallContext();
const { database, databaseResult: result, errors, busy, status } = installation;

const NAMES: Record<InstallDatabaseServer, string> = { mysql: 'MySQL / MariaDB', postgresql: 'PostgreSQL' };
const servers = computed(() =>
  (['mysql', 'postgresql'] as const).map((value) => ({
    value,
    label: NAMES[value],
    disabled: !status.value?.databaseServers.includes(value),
  }))
);
const resultTitle = computed(() => {
  if (result.value === null) return '';
  if (result.value.server === null) return t('installation.database.failed');
  return result.value.usable
    ? t('installation.database.connected', { server: result.value.server })
    : t('installation.database.refused');
});
</script>

<template>
  <InstallHeading :title="t('installation.database.title')" :lead="t('installation.database.lead')" />
  <slot />
  <UiForm :errors="errors.database" @submit="installation.submitDatabase()">
    <UiField :label="t('installation.database.server')" name="server">
      <UiSegmentedControl v-model="database.server" :options="servers" class="w-fit" />
    </UiField>
    <div class="grid grid-cols-[1fr_120px] gap-x-3.5">
      <UiField :label="t('installation.database.host')" name="host" required>
        <UiInput v-model="database.host" autocomplete="off" spellcheck="false" class="h-10" />
      </UiField>
      <UiField :label="t('installation.database.port')" name="port" required>
        <UiInput v-model="database.port" type="number" min="1" max="65535" class="h-10" />
      </UiField>
    </div>
    <div class="grid grid-cols-2 gap-x-3.5 gap-y-[18px] max-[520px]:grid-cols-1">
      <UiField :label="t('installation.database.user')" name="user" required>
        <UiInput v-model="database.user" autocomplete="off" spellcheck="false" class="h-10" />
      </UiField>
      <UiField :label="t('installation.database.password')" name="password">
        <UiPasswordInput v-model="database.password" autocomplete="new-password" class="h-10" />
      </UiField>
    </div>
    <UiField :label="t('installation.database.name')" :help="t('installation.database.name_help')" name="name" required>
      <UiInput v-model="database.name" autocomplete="off" spellcheck="false" class="h-10" />
    </UiField>
    <div>
      <UiButton icon="database" class="h-10" :loading="busy" @click="installation.testDatabase()">
        {{ t('installation.database.button_test') }}
      </UiButton>
    </div>
    <div aria-live="polite">
      <UiAlert v-if="result" :variant="result.usable ? 'success' : 'danger'" :title="resultTitle">
        {{ result.message }}
      </UiAlert>
    </div>
    <InstallFooter back>
      <UiButton type="submit" variant="primary" class="h-10" :disabled="busy || !result?.usable">
        {{ t('installation.layout.button_continue') }}
      </UiButton>
    </InstallFooter>
  </UiForm>
</template>
