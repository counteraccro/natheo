<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Champ d'une option système ou utilisateur, choisi par son type : interrupteur, liste, texte, adresse, email, zone
 * de texte, script à chasse fixe, textes par langue dans des onglets ; une option en lecture seule est verrouillée
 */
import { computed, ref } from 'vue';
import { UiField, UiIcon, UiInput, UiSelect, UiSwitch, UiTabs, UiTextarea } from '@ui';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminOption, AdminOptionValue } from '@/ts/Admin/Api/AdminOption.type';
import type { TabItem } from '@/ts/Admin/Ui/Display/UiTabs.type';

const props = defineProps<{
  option: AdminOption;
  /** Valeur affichée : celle de la ressource ou la saisie en cours */
  modelValue: AdminOptionValue;
  disabled?: boolean;
  /** Mention « Enregistré » après un enregistrement immédiat */
  saved?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: AdminOptionValue] }>();

const { t, bootstrap } = useAdminContext();
const readOnly = computed(() => !props.option.permissions.edit);
const locked = computed(() => readOnly.value || props.disabled);
const help = computed(() => props.option.help ?? undefined);
const placeholder = computed(() => props.option.placeholder ?? undefined);

const translatable = computed(() => props.option.translations.length > 0);
const locales = computed(() => props.option.translations.map((translation) => translation.locale));
const defaultLocale = computed(() => locales.value[0] ?? bootstrap.defaultLocale);
const locale = ref(defaultLocale.value);
const texts = computed(() => (typeof props.modelValue === 'object' ? props.modelValue : {}));
const tabs = computed<TabItem[]>(() =>
  locales.value.map((code) => ({ id: code, label: localeName(code, bootstrap.locale) }))
);

const text = computed(() => (typeof props.modelValue === 'string' ? props.modelValue : ''));
const inputType = computed(
  () => ({ url: 'url', email: 'email' })[props.option.type as string] as 'url' | 'email' | undefined
);
const codeRows = computed(() => Math.min(12, Math.max(4, text.value.split('\n').length + 1)));

const setText = (value: string | number | null | undefined): void => emit('update:modelValue', String(value ?? ''));
const setTranslation = (code: string, value: string | null | undefined): void =>
  emit('update:modelValue', { ...texts.value, [code]: value ?? '' });

const filled = (code: string): boolean => (texts.value[code] ?? '').trim() !== '';

/** Texte servi à la place d'une langue vide, dans l'ordre du serveur : langue par défaut puis première remplie */
const emptyHint = computed(() => {
  if (filled(locale.value)) return undefined;
  const served = filled(defaultLocale.value) ? defaultLocale.value : locales.value.find(filled);
  if (served !== undefined) {
    const language = new Intl.DisplayNames([bootstrap.locale], { type: 'language' }).of(served);
    return t('admin_app.option.empty_default', { language: language ?? served });
  }
  return props.option.emptyFallback ? t('admin_app.option.empty_theme') : t('admin_app.option.empty_none');
});
</script>

<template>
  <div class="flex max-w-[760px] flex-col gap-2" :class="{ 'max-w-none': option.type === 'code' }">
    <UiSwitch
      v-if="option.type === 'boolean'"
      :model-value="modelValue === true"
      :label="option.label"
      :description="help"
      :disabled="locked"
      @update:model-value="emit('update:modelValue', $event)"
    />
    <UiField v-else :label="option.label" :help="help" :name="option.id" :required="option.required">
      <template v-if="translatable">
        <UiTabs v-model="locale" :tabs="tabs" :label="t('admin_app.option.languages', { label: option.label })">
          <template v-for="code in locales" :key="code" #[code]>
            <UiTextarea
              v-if="option.type === 'textarea'"
              :model-value="texts[code] ?? ''"
              :placeholder="placeholder"
              :readonly="locked"
              :lang="code"
              @update:model-value="setTranslation(code, $event)"
            />
            <UiInput
              v-else
              :model-value="texts[code] ?? ''"
              :placeholder="placeholder"
              :readonly="locked"
              :lang="code"
              class="max-w-[480px]"
              @update:model-value="setTranslation(code, $event === null ? '' : String($event))"
            />
          </template>
        </UiTabs>
      </template>
      <div v-else-if="option.type === 'choice'" class="max-w-[320px]">
        <UiSelect :model-value="text" :options="option.choices" :disabled="locked" @update:model-value="setText" />
      </div>
      <UiTextarea
        v-else-if="option.type === 'code'"
        :model-value="text"
        :rows="codeRows"
        :placeholder="placeholder"
        :readonly="locked"
        spellcheck="false"
        autocapitalize="off"
        class="font-mono text-[12.5px] leading-relaxed whitespace-pre"
        @update:model-value="setText"
      />
      <UiTextarea
        v-else-if="option.type === 'textarea'"
        :model-value="text"
        :placeholder="placeholder"
        :readonly="locked"
        @update:model-value="setText"
      />
      <div v-else-if="readOnly" class="relative max-w-[480px]">
        <UiIcon
          name="lock"
          class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-fg-subtle"
        />
        <UiInput :model-value="text" :type="inputType" :placeholder="placeholder" readonly class="border-dashed pl-9" />
      </div>
      <UiInput
        v-else
        :model-value="text"
        :type="inputType"
        :placeholder="placeholder"
        :readonly="disabled"
        spellcheck="false"
        class="max-w-[480px]"
        @update:model-value="setText"
      />
      <template v-if="translatable && emptyHint" #below>
        <p class="m-0 text-sm text-fg-muted">{{ emptyHint }}</p>
      </template>
    </UiField>
    <span v-if="saved" class="inline-flex items-center gap-1.5 text-[13px] font-semibold text-success" role="status">
      <UiIcon name="check" class="size-4" />
      {{ t('admin_app.option.saved') }}
    </span>
  </div>
</template>
