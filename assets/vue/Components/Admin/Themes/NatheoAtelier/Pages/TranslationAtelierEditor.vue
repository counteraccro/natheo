<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Volet Natheo-Atelier de l'édition d'un domaine : titre, état et boutons en tête, langues et clés dessous
 */
import { UiButton } from '@ui';
import TranslationEditToolbar from '@admin/Modules/Translation/TranslationEditToolbar.vue';
import TranslationMessageList from '@admin/Modules/Translation/TranslationMessageList.vue';
import { useTranslationEditor } from '@/vue/Composables/Admin/Translation/useTranslationEditor';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';

const { t } = useAdminContext();
const editor = useTranslationEditor();
const { domain, changed, saving } = editor;
</script>

<template>
  <div class="max-w-[760px] px-10 pt-[26px] pb-40 max-md:p-5">
    <div class="flex flex-wrap items-start justify-between gap-4 pb-5">
      <div>
        <h1 class="m-0 font-mono text-xl leading-tight font-[650]">{{ domain }}</h1>
        <p class="m-0 mt-1.5 max-w-[60ch] text-fg-muted">{{ t('translation.edit.description') }}</p>
      </div>
      <div class="flex items-center gap-2">
        <span class="flex items-center gap-1.5 text-[13px] text-fg-muted" role="status">
          <span class="size-2 rounded-full" :class="changed.length > 0 ? 'bg-warning' : 'bg-success'" />
          {{
            changed.length > 0
              ? t('translation.edit.state_dirty_short', { count: changed.length })
              : t('translation.edit.state_saved_short')
          }}
        </span>
        <UiButton variant="secondary" size="sm" :disabled="changed.length === 0 || saving" @click="editor.reset()">
          {{ t('translation.edit.reset_short') }}
        </UiButton>
        <UiButton
          icon="check"
          size="sm"
          :loading="saving"
          :disabled="changed.length === 0 || saving"
          @click="editor.save()"
        >
          {{ t('translation.edit.save') }}
        </UiButton>
      </div>
    </div>
    <TranslationEditToolbar :editor="editor">
      <TranslationMessageList :editor="editor" stacked />
    </TranslationEditToolbar>
  </div>
</template>
