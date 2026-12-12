<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Clés de la langue ouverte : conflit d'enregistrement, erreurs du dernier envoi, liste paginée
 */
import { computed } from 'vue';
import { UiAlert, UiButton, UiErrorSummary, UiForm, UiPagination, UiSkeleton } from '@ui';
import TranslationMessageRow from '@admin/Modules/Translation/TranslationMessageRow.vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { TranslationEditor } from '@/vue/Composables/Admin/Translation/useTranslationEditor';

const props = defineProps<{ editor: TranslationEditor; stacked?: boolean }>();

const { t, bootstrap } = useAdminContext();
const language = computed(() => localeName(props.editor.locale.value, bootstrap.locale));
</script>

<template>
  <UiForm :errors="editor.errors" class="grid gap-3" @submit.prevent="editor.save()">
    <UiAlert v-if="editor.conflict.value" variant="warning" role="alert">
      <p class="m-0 text-fg">{{ t('translation.conflict.message', { language }) }}</p>
      <div class="mt-2.5 flex flex-wrap gap-2">
        <UiButton variant="secondary" size="sm" @click="editor.keepMine()">{{
          t('translation.conflict.keep')
        }}</UiButton>
        <UiButton variant="secondary" size="sm" @click="editor.dropMine()">{{
          t('translation.conflict.drop')
        }}</UiButton>
      </div>
    </UiAlert>
    <UiErrorSummary />
    <UiSkeleton v-if="editor.loading.value" :lines="8" />
    <p v-else-if="editor.messages.value.length === 0" class="m-0 py-8 text-center text-fg-muted">
      {{
        editor.filter.value === 'untranslated' && editor.search.value.trim() === ''
          ? t('translation.edit.empty_untranslated')
          : t('translation.edit.empty')
      }}
    </p>
    <ul
      v-else
      class="m-0 list-none p-0"
      :class="stacked && 'border-t border-line'"
      :aria-label="t('translation.edit.list', { language })"
    >
      <TranslationMessageRow
        v-for="message in editor.messages.value"
        :key="message.key"
        :editor="editor"
        :message="message"
        :stacked="stacked"
      />
    </ul>
    <UiPagination
      v-if="editor.total.value > editor.itemsPerPage.value"
      v-model:page="editor.page.value"
      v-model:items-per-page="editor.itemsPerPage.value"
      :total-items="editor.total.value"
    />
  </UiForm>
</template>
