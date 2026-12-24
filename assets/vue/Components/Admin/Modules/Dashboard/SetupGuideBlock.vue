<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Bloc de l'aide à la configuration : réglages encore à leur valeur d'installation, liens vers les options et les tokens,
 * masquage définitif
 */
import { computed, onMounted, ref, shallowRef } from 'vue';
import { AdminDashboardBlock, UiButton, UiIcon, notify, type DashboardBlockProps } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useConfirm } from '@/vue/Composables/Admin/useConfirm';
import { notifyApiError } from '@/vue/Composables/Global/Api/notifyApiError';
import type { AdminSetupCheck, AdminSetupGuide } from '@/ts/Admin/Api/AdminDashboard.type';

defineProps<DashboardBlockProps>();

const { api, t, menu } = useAdminContext();
const { confirm } = useConfirm();
const guide = shallowRef<AdminSetupGuide | null>(null);
const hiding = ref(false);

onMounted(async () => {
  try {
    guide.value = await api.get<AdminSetupGuide>('/admin/setup_guide');
  } catch {
    guide.value = null;
  }
});

const done = computed(() => guide.value?.checks.filter((check) => check.ok).length ?? 0);

/**
 * Texte, lien et tokens d'une vérification
 * @param check
 */
const lineOf = (check: AdminSetupCheck) => {
  const tokens = check.id === 'api_token';
  const texts = {
    site_name: [t('dashboard.setup_guide.site_name_ok'), t('dashboard.setup_guide.site_name_todo')],
    site_address: [
      t('dashboard.setup_guide.site_address_ok'),
      check.editable
        ? t('dashboard.setup_guide.site_address_todo')
        : t('dashboard.setup_guide.site_address_todo_super_admin'),
    ],
    site_open: [t('dashboard.setup_guide.site_open_ok'), t('dashboard.setup_guide.site_open_todo')],
    api_token: [t('dashboard.setup_guide.api_token_ok'), t('dashboard.setup_guide.api_token_todo')],
  }[check.id];
  return {
    ...check,
    text: check.ok ? texts[0] : texts[1],
    href: menu.hrefOf(tokens ? 'api_token_public' : 'option_system'),
    link: tokens ? t('dashboard.setup_guide.link_tokens') : t('dashboard.setup_guide.link_options'),
  };
};

const hide = async (): Promise<void> => {
  const ok = await confirm({
    title: t('dashboard.setup_guide.confirm_title'),
    message: t('dashboard.setup_guide.confirm_text'),
    confirmLabel: t('dashboard.setup_guide.confirm_button'),
    confirmIcon: 'eye-slash',
  });
  if (!ok) return;
  hiding.value = true;
  try {
    guide.value = await api.patch<AdminSetupGuide>('/admin/setup_guide', { dismissed: true });
    notify('success', t('dashboard.setup_guide.hidden'));
  } catch (caught) {
    notifyApiError(caught);
  } finally {
    hiding.value = false;
  }
};
</script>

<template>
  <template v-if="guide && !guide.dismissed">
    <AdminDashboardBlock
      v-if="guide.complete"
      :block="block"
      :title="t('dashboard.setup_guide.complete_title')"
      tone="success"
      bare
    >
      <div class="flex flex-wrap items-center gap-3 px-5 py-4">
        <UiIcon name="check-circle" class="size-5 shrink-0 text-success" />
        <p class="m-0 min-w-0 flex-1">
          <strong>{{ t('dashboard.setup_guide.complete_title') }}</strong>
          <span class="block text-sm text-fg-subtle">{{ t('dashboard.setup_guide.complete_text') }}</span>
        </p>
        <UiButton size="sm" :loading="hiding" @click="hide">{{ t('dashboard.setup_guide.hide') }}</UiButton>
      </div>
    </AdminDashboardBlock>
    <AdminDashboardBlock v-else :block="block" :title="t('dashboard.setup_guide.title')" icon="sliders" tone="warning">
      <template #aside>
        <span class="flex items-center gap-2.5 text-sm font-semibold whitespace-nowrap text-fg-muted">
          <span class="flex gap-[3px]" aria-hidden="true">
            <i
              v-for="check in guide.checks"
              :key="check.id"
              class="h-1.5 w-[22px] rounded-full"
              :class="check.ok ? 'bg-success' : 'bg-line-strong'"
            />
          </span>
          {{ t('dashboard.setup_guide.progress', { done, total: guide.checks.length }) }}
        </span>
      </template>
      <p class="m-0 px-5 pt-3 text-sm text-fg-muted">{{ t('dashboard.setup_guide.description') }}</p>
      <ul class="m-0 list-none p-0 py-1.5">
        <li
          v-for="line in guide.checks.map(lineOf)"
          :key="line.id"
          class="grid grid-cols-[22px_minmax(0,1fr)_auto] items-start gap-3 px-5 py-2.5 not-first:border-t not-first:border-line"
        >
          <UiIcon
            :name="line.ok ? 'check-circle' : 'exclamation-circle'"
            class="size-[18px]"
            :class="line.ok ? 'text-success' : 'text-warning'"
          />
          <p class="m-0" :class="line.ok ? 'text-fg-muted' : ''">
            {{ line.text }}
            <small v-if="line.tokens.length" class="mt-0.5 block text-[12.5px] text-fg-subtle">
              {{ t('dashboard.setup_guide.tokens', { tokens: line.tokens.join(', ') }) }}
            </small>
          </p>
          <a
            v-if="!line.ok && line.editable && line.href"
            :href="line.href"
            class="ui-ring rounded-xs text-sm font-semibold whitespace-nowrap text-primary no-underline hover:underline"
            >{{ line.link }}</a
          >
          <span v-else />
        </li>
      </ul>
      <div
        class="flex flex-wrap items-center gap-2 border-t border-line py-2.5 pr-3.5 pl-5 text-[12.5px] text-fg-subtle"
      >
        <UiIcon name="info" class="size-4" />
        <span class="flex-1">{{ t('dashboard.setup_guide.footer') }}</span>
        <UiButton size="sm" :loading="hiding" @click="hide">{{ t('dashboard.setup_guide.hide') }}</UiButton>
      </div>
    </AdminDashboardBlock>
  </template>
</template>
