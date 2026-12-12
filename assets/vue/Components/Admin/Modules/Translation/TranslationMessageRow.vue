<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Une clé : son champ dans la langue ouverte, ses états, la valeur de référence, les paramètres à garder et ses
 * actions (annuler la saisie, revenir à la valeur livrée, supprimer une orpheline)
 */
import { computed } from 'vue';
import { UiBadge, UiField, UiInput, UiTextarea } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { formatDate, localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { TranslationEditor } from '@/vue/Composables/Admin/Translation/useTranslationEditor';
import type { AdminTranslationMessage } from '@/ts/Admin/Api/AdminTranslation.type';

const props = defineProps<{
  editor: TranslationEditor;
  message: AdminTranslationMessage;
  /** Clé au-dessus du champ plutôt qu'à sa gauche */
  stacked?: boolean;
}>();

/** Au-delà, la valeur est saisie dans une zone de texte */
const LONG_VALUE = 80;

const { t, bootstrap } = useAdminContext();
const value = computed(() => props.editor.valueOf(props.message));
const pending = computed(() => props.editor.isPending(props.message));
const theirs = computed(() => props.editor.theirs(props.message));
const invalid = computed(() => props.editor.errors.messagesFor(props.message.key).length > 0);
const long = computed(() => Math.max(value.value.length, props.message.referenceValue?.length ?? 0) > LONG_VALUE);
const referenceLocale = computed(() => props.editor.set.value?.referenceLocale ?? '');
const showReference = computed(() => !props.message.orphan && props.editor.locale.value !== referenceLocale.value);
const backToSource = computed(() => props.message.overridden && value.value === (props.message.sourceValue ?? ''));
const source = computed(() => props.message.sourceValue ?? t('translation.message.untranslated_source'));
const update = (next: string | number | null | undefined): void =>
  props.editor.update(props.message, String(next ?? ''));
</script>

<template>
  <li
    class="grid gap-x-5 gap-y-2 border-b border-line py-4 pl-3.5 last:border-b-0"
    :class="[
      stacked ? 'grid-cols-1' : 'grid-cols-[minmax(180px,32%)_minmax(0,1fr)] max-[860px]:grid-cols-1',
      invalid ? 'shadow-[inset_3px_0_0_var(--color-danger)]' : pending && 'shadow-[inset_3px_0_0_var(--color-primary)]',
    ]"
  >
    <div class="flex min-w-0 gap-1.5" :class="stacked ? 'flex-row flex-wrap items-center' : 'flex-col items-start'">
      <span class="font-mono text-[12.5px] [overflow-wrap:anywhere] text-fg-muted" aria-hidden="true">
        {{ message.key }}
      </span>
      <span class="flex flex-wrap gap-1">
        <UiBadge v-if="message.orphan" tone="danger" :dot="false">{{ t('translation.message.badge_orphan') }}</UiBadge>
        <UiBadge v-if="message.untranslated && !pending" tone="warning" :dot="false">
          {{ t('translation.message.badge_untranslated') }}
        </UiBadge>
        <UiBadge v-if="message.overridden && !message.orphan" tone="primary" :dot="false">
          {{ t('translation.message.badge_overridden') }}
        </UiBadge>
        <UiBadge v-if="pending" :dot="false">{{ t('translation.message.badge_pending') }}</UiBadge>
      </span>
    </div>
    <div class="grid min-w-0 gap-1.5" :lang="editor.locale.value">
      <UiField :label="message.key" :name="message.key" hide-label>
        <UiTextarea
          v-if="long"
          :model-value="value"
          :rows="3"
          :readonly="message.orphan"
          :lang="editor.locale.value"
          spellcheck="true"
          :placeholder="message.untranslated ? t('translation.message.placeholder') : undefined"
          @update:model-value="update"
        />
        <UiInput
          v-else
          :model-value="value"
          :readonly="message.orphan"
          :lang="editor.locale.value"
          spellcheck="true"
          :placeholder="message.untranslated ? t('translation.message.placeholder') : undefined"
          @update:model-value="update"
        />
      </UiField>
      <div class="grid gap-1.5 text-[12.5px] text-fg-subtle empty:hidden">
        <p v-if="theirs !== null" class="m-0 rounded-md bg-warning-soft px-2.5 py-2 text-warning">
          {{
            message.updatedBy
              ? t('translation.message.theirs_by', { login: message.updatedBy.login })
              : t('translation.message.theirs')
          }}
          <q class="text-fg">{{ theirs }}</q>
        </p>
        <p v-if="showReference" class="m-0">
          {{ localeName(referenceLocale, bootstrap.locale) }}
          <q class="text-fg-muted" :lang="referenceLocale">{{ message.referenceValue }}</q>
        </p>
        <p v-if="message.parameters.length > 0" class="m-0 flex flex-wrap items-baseline gap-x-2.5 gap-y-1">
          <span>{{ t('translation.message.parameters') }}</span>
          <span class="inline-flex flex-wrap gap-1">
            <code
              v-for="parameter in message.parameters"
              :key="parameter"
              class="rounded-sm bg-surface px-1.5 font-mono text-[11.5px] text-fg-muted shadow-[inset_0_0_0_1px_var(--color-line)]"
              v-text="'{' + parameter + '}'"
            />
          </span>
        </p>
        <p v-if="message.orphan" class="m-0 flex flex-wrap items-baseline gap-x-2.5 gap-y-1">
          <span>{{ t('translation.message.orphan_note') }}</span>
          <button type="button" class="translation-link text-danger" @click="editor.revert(message)">
            {{ t('translation.message.orphan_delete') }}
          </button>
        </p>
        <p v-else-if="pending" class="m-0 flex flex-wrap items-baseline gap-x-2.5 gap-y-1">
          <span>
            {{ backToSource ? t('translation.message.pending_source_note') : t('translation.message.pending_note') }}
          </span>
          <button type="button" class="translation-link text-primary" @click="editor.undo(message.key)">
            {{ t('translation.message.undo') }}
          </button>
        </p>
        <p v-else-if="message.overridden" class="m-0 flex flex-wrap items-baseline gap-x-2.5 gap-y-1">
          <span>
            {{
              message.updatedBy
                ? t('translation.message.overridden_by', {
                    login: message.updatedBy.login,
                    date: formatDate(message.updatedAt, bootstrap.locale),
                  })
                : t('translation.message.overridden_on', { date: formatDate(message.updatedAt, bootstrap.locale) })
            }}
            {{ t('translation.message.source') }}
            <q class="text-fg-muted">{{ source }}</q>
          </span>
          <button type="button" class="translation-link text-primary" @click="editor.revert(message)">
            {{ t('translation.message.revert') }}
          </button>
        </p>
      </div>
    </div>
  </li>
</template>

<style scoped>
.translation-link {
  padding: 0;
  border: 0;
  background: none;
  font: inherit;
  font-weight: 600;
  text-decoration: underline;
  text-underline-offset: 2px;
  cursor: pointer;
}
q {
  quotes: '«\00a0' '\00a0»';
}
</style>
