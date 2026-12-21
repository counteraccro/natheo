<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Colonne de l'éditeur de page sur écran large : état de la sauvegarde automatique, retour et actions, suppression à
 * part, puis informations de la page
 */
import { computed } from 'vue';
import { UiButton, UiIcon } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import PageActionButton from '@admin/Modules/Page/PageActionButton.vue';
import PageAutosaveStatus from '@admin/Modules/Page/PageAutosaveStatus.vue';
import type { PageActions } from '@/vue/Composables/Admin/Page/usePageActions';
import type { FormMetaItem } from '@/vue/Composables/Admin/Screen/useFormMeta';

const props = defineProps<{ actions: PageActions; formId: string; meta: FormMetaItem[] }>();

const { t } = useAdminContext();
const first = computed(() => props.actions.main.value[0] ?? null);
/** Actions sous la première, en pleine largeur */
const others = computed(() => [
  ...props.actions.main.value.slice(1),
  ...(props.actions.preview.value ? [props.actions.preview.value] : []),
  ...props.actions.secondary.value,
]);

const PANEL = 'rounded-lg border border-line bg-bg shadow-panel';
</script>

<template>
  <aside class="flex flex-col gap-5 xl:sticky xl:top-20">
    <section :class="PANEL" class="max-xl:hidden">
      <header v-if="actions.showsAutosave.value" class="flex items-center gap-3 border-b border-line px-5 py-4">
        <PageAutosaveStatus :text="actions.autosaveText.value" :tone="actions.autosaveTone.value" />
      </header>
      <div class="flex flex-col gap-3 px-5 py-4">
        <div class="flex gap-2">
          <UiButton size="sm" icon="chevron-left" class="flex-1" @click="actions.back()">
            {{ t('page.actions.back') }}
          </UiButton>
          <PageActionButton v-if="first" :action="first" :form-id="formId" class="flex-1" />
        </div>
        <PageActionButton v-for="action in others" :key="action.id" :action="action" :form-id="formId" class="w-full" />
        <template v-if="actions.remove.value">
          <hr class="m-0 border-0 border-t border-line" />
          <PageActionButton :action="actions.remove.value" :form-id="formId" class="w-full" />
        </template>
      </div>
    </section>

    <section v-if="meta.length" :class="PANEL">
      <header class="flex items-center gap-3 border-b border-line px-5 py-4">
        <span class="grid size-8 shrink-0 place-items-center rounded-sm bg-surface text-fg-muted" aria-hidden="true">
          <UiIcon name="info" class="size-[18px]" />
        </span>
        <div class="min-w-0">
          <h2 class="m-0 text-md font-[650]">{{ t('admin_app.screen.meta_title') }}</h2>
          <p class="m-0 mt-0.5 text-sm text-fg-subtle">{{ t('admin_app.screen.meta_description') }}</p>
        </div>
      </header>
      <dl class="m-0 flex flex-col gap-3 p-5 text-sm">
        <div v-for="item in meta" :key="item.name" class="flex justify-between gap-4">
          <dt class="shrink-0 text-fg-subtle">{{ item.label }}</dt>
          <dd class="m-0 min-w-0 text-right font-semibold [overflow-wrap:anywhere] text-fg" :title="item.title">
            {{ item.value }}
          </dd>
        </div>
      </dl>
    </section>
  </aside>
</template>
