<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Édition d'un domaine de traduction : langue en onglets et ses clés, état de la saisie, boutons et compteurs à droite
 */
import { AdminPageHeader, UiButton } from '@ui';
import TranslationEditToolbar from '@admin/Modules/Translation/TranslationEditToolbar.vue';
import TranslationMessageList from '@admin/Modules/Translation/TranslationMessageList.vue';
import { useTranslationEditor } from '@/vue/Composables/Admin/Translation/useTranslationEditor';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { usePageTitle } from '@/vue/Composables/Admin/usePageTitle';

const { t } = useAdminContext();
const editor = useTranslationEditor();
const { domain, set, changed, saving } = editor;

usePageTitle(() => ({ title: domain.value, icon: 'language' }));
</script>

<template>
  <AdminPageHeader :title="domain" :description="t('translation.edit.description')" icon="language" />
  <div class="grid grid-cols-[minmax(0,1fr)_280px] items-start gap-5 max-[1280px]:grid-cols-1">
    <section
      class="min-w-0 rounded-lg border border-line bg-bg p-5 shadow-panel"
      :aria-label="t('translation.edit.panel', { domain })"
    >
      <TranslationEditToolbar :editor="editor">
        <TranslationMessageList :editor="editor" />
      </TranslationEditToolbar>
    </section>
    <aside class="sticky top-5 max-[1280px]:static max-[1280px]:row-start-1">
      <section class="flex flex-col gap-3 rounded-lg border border-line bg-bg p-4 shadow-panel">
        <p class="m-0 flex items-center gap-2 text-[13px] font-medium text-fg-muted" role="status">
          <span class="size-2 rounded-full" :class="changed.length > 0 ? 'bg-warning' : 'bg-success'" />
          {{
            changed.length > 0
              ? t('translation.edit.state_dirty', { count: changed.length })
              : t('translation.edit.state_saved')
          }}
        </p>
        <div class="flex flex-col gap-2 max-[1280px]:flex-row">
          <UiButton
            icon="check"
            size="sm"
            :loading="saving"
            :disabled="changed.length === 0 || saving"
            @click="editor.save()"
          >
            {{ t('translation.edit.save') }}
          </UiButton>
          <UiButton
            variant="secondary"
            size="sm"
            icon="undo"
            :disabled="changed.length === 0 || saving"
            @click="editor.reset()"
          >
            {{ t('translation.edit.reset') }}
          </UiButton>
        </div>
        <dl v-if="set" class="m-0 grid gap-2 border-t border-line pt-3 text-[13px]">
          <div class="flex justify-between gap-2.5">
            <dt class="text-fg-subtle">{{ t('translation.edit.facts_total') }}</dt>
            <dd class="m-0 font-semibold tabular-nums">{{ set.total }}</dd>
          </div>
          <div class="flex justify-between gap-2.5">
            <dt class="text-fg-subtle">{{ t('translation.edit.facts_untranslated') }}</dt>
            <dd class="m-0 font-semibold tabular-nums">{{ set.untranslated }}</dd>
          </div>
          <div class="flex justify-between gap-2.5">
            <dt class="text-fg-subtle">{{ t('translation.edit.facts_overridden') }}</dt>
            <dd class="m-0 font-semibold tabular-nums">{{ set.overridden }}</dd>
          </div>
          <div v-if="set.orphan > 0" class="flex justify-between gap-2.5">
            <dt class="text-fg-subtle">{{ t('translation.edit.facts_orphan') }}</dt>
            <dd class="m-0 font-semibold tabular-nums">{{ set.orphan }}</dd>
          </div>
        </dl>
        <p class="m-0 text-[12.5px] text-fg-subtle">{{ t('translation.edit.note') }}</p>
      </section>
    </aside>
  </div>
</template>
