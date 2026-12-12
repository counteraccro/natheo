<script setup lang="ts" generic="T extends ScreenItem">
/**
 * @author Gourdon Aymeric
 * @version 1.7
 * Champs affichés d'une section d'un écran de formulaire décrit par des données, communs aux thèmes : champs par langue en
 * onglets (langue partagée par les sections, champs d'une même liste dans les mêmes onglets), texte, zone de texte, éditeur de texte, liste, date, couleur, interrupteur et
 * composant du module (v-model sur ses propriétés envoyées, placement dans une section wide)
 */
import { computed } from 'vue';
import { UiCheckbox, UiColorInput, UiField, UiInput, UiSelect, UiSwitch, UiTabs, UiTextarea, UiTextEditor } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { toComponent } from '@/vue/Composables/Admin/Screen/adminTheme';
import { localeName } from '@/vue/Composables/Admin/Screen/screenFormat';
import { submittedNames } from '@/vue/Composables/Admin/Screen/useFormScreen';
import type {
  ComponentField,
  FormField,
  FormPlacement,
  FormScreenState,
  TranslationsField,
} from '@/ts/Admin/Screen/FormScreen.type';
import type { ScreenItem } from '@/ts/Admin/Screen/Screen.type';
import type { AdminEditorKeyword } from '@/ts/Admin/Editor/AdminEditor.type';

const props = defineProps<{ screen: FormScreenState<T>; fields: FormField[]; placement?: FormPlacement }>();

const { t, bootstrap } = useAdminContext();
const { data } = props.screen.resource;
const { canEdit, copying, activeLocale } = props.screen;

const row = computed(() => (data.value ?? {}) as Record<string, unknown>);
const visible = computed(() => props.fields.filter((field) => field.visibleWhen?.(row.value) !== false));
const isTranslations = (field: FormField | undefined, name: string): field is TranslationsField =>
  field?.type === 'translations' && field.name === name;
/** Champs par langue d'une même liste qui suivent le premier, affichés dans ses onglets */
const followers = computed(
  () => new Set(visible.value.filter((field, index) => isTranslations(visible.value[index - 1], field.name)))
);
/** Champ par langue et ceux de sa liste qui le suivent */
const groupOf = (field: TranslationsField): TranslationsField[] => {
  const group: TranslationsField[] = [];
  for (const candidate of visible.value.slice(visible.value.indexOf(field))) {
    if (!isTranslations(candidate, field.name)) break;
    group.push(candidate);
  }
  return group;
};
const keyOf = (field: FormField): string =>
  field.type === 'translations' ? `${field.name}.${field.field}` : field.name;
const locales = props.screen.locales;
const tabs = locales.map((code) => ({ id: code, label: localeName(code, bootstrap.locale) }));
const currentLocaleName = localeName(props.screen.currentLocale, bootstrap.locale);
const components = new Map(
  props.fields
    .filter((field) => field.type === 'component')
    .map((field) => [field.name, toComponent(field.component)] as const)
);

/** Props du composant : placement, et v-model de chacune de ses propriétés envoyées */
const componentProps = (field: ComponentField): Record<string, unknown> => {
  const bound: Record<string, unknown> = props.placement ? { placement: props.placement } : {};
  if (field.submit) {
    submittedNames(field).forEach((name) => {
      bound[name] = row.value[name];
      bound[`onUpdate:${name}`] = (value: unknown) => (row.value[name] = value);
    });
  }
  return bound;
};
const prefixesOf = (field: TranslationsField): Record<string, string> =>
  Object.fromEntries(locales.map((code, index) => [code, `${field.name}[${index}]`]));
const labelOf = (field: FormField): string => (field.label ? t(field.label) : '');
const helpOf = (field: FormField): string | undefined => (field.help ? t(field.help) : undefined);
const placeholderOf = (field: { placeholder?: string }): string | undefined =>
  field.placeholder ? t(field.placeholder) : undefined;
const keywordsOf = (field: { keywords?: (data: Record<string, unknown>) => AdminEditorKeyword[] }) =>
  field.keywords?.(row.value) ?? [];
const selectOptions = (field: Extract<FormField, { type: 'select' }>) =>
  field.options.map((option) => ({ value: option.value, label: t(option.label) }));
</script>

<template>
  <template v-for="field in visible" :key="keyOf(field)">
    <template v-if="followers.has(field)" />
    <UiTabs
      v-else-if="field.type === 'translations'"
      v-model="activeLocale"
      :tabs="tabs"
      :label="t('admin_app.screen.translations_label')"
      :error-prefixes="prefixesOf(field)"
    >
      <template v-for="tab in tabs" :key="tab.id" #[tab.id]>
        <UiField
          v-for="member in groupOf(field)"
          :key="member.field"
          :name="screen.translationPath(member, tab.id)"
          :label="`${labelOf(member)} (${tab.label})`"
          :help="
            screen.isCopied(member, tab.id)
              ? t('admin_app.screen.translations_copied', { locale: currentLocaleName })
              : helpOf(member)
          "
          required
        >
          <UiTextEditor
            v-if="member.input === 'textEditor'"
            :model-value="screen.translation(member, tab.id)"
            :preset="member.preset"
            :rows="member.rows"
            :placeholder="placeholderOf(member)"
            :keywords="keywordsOf(member)"
            :lang="tab.id"
            :readonly="!canEdit"
            :disabled="canEdit && screen.isCopied(member, tab.id)"
            @update:model-value="screen.setTranslation(member, tab.id, String($event ?? ''))"
          />
          <UiInput
            v-else
            :model-value="screen.translation(member, tab.id)"
            :maxlength="member.maxlength"
            :counter="member.maxlength !== undefined"
            :disabled="!canEdit || screen.isCopied(member, tab.id)"
            @update:model-value="screen.setTranslation(member, tab.id, String($event ?? ''))"
          />
          <template v-if="member.copyFromCurrent && canEdit" #below>
            <UiCheckbox
              :model-value="copying"
              :label="t('admin_app.screen.translations_copy', { locale: currentLocaleName })"
              @update:model-value="screen.setCopying($event)"
            />
          </template>
        </UiField>
      </template>
    </UiTabs>
    <UiField v-else-if="field.type === 'text'" :name="field.name" :label="labelOf(field)" :help="helpOf(field)">
      <UiInput
        v-model="row[field.name] as string"
        :maxlength="field.maxlength"
        :counter="field.maxlength !== undefined"
        :disabled="!canEdit"
      />
    </UiField>
    <UiField v-else-if="field.type === 'textarea'" :name="field.name" :label="labelOf(field)" :help="helpOf(field)">
      <UiTextarea
        v-model="row[field.name] as string"
        :maxlength="field.maxlength"
        :counter="field.maxlength !== undefined"
        :disabled="!canEdit"
      />
    </UiField>
    <UiField v-else-if="field.type === 'textEditor'" :name="field.name" :label="labelOf(field)" :help="helpOf(field)">
      <UiTextEditor
        v-model="row[field.name] as string"
        :preset="field.preset"
        :rows="field.rows"
        :placeholder="placeholderOf(field)"
        :keywords="keywordsOf(field)"
        :readonly="!canEdit"
      />
    </UiField>
    <UiField v-else-if="field.type === 'select'" :name="field.name" :label="labelOf(field)" :help="helpOf(field)">
      <UiSelect v-model="row[field.name] as string" :options="selectOptions(field)" :disabled="!canEdit" />
    </UiField>
    <UiField v-else-if="field.type === 'date'" :name="field.name" :label="labelOf(field)" :help="helpOf(field)">
      <UiInput
        type="date"
        :model-value="String(row[field.name] ?? '').slice(0, 10)"
        :min="field.min?.()"
        :disabled="!canEdit"
        class="max-w-[220px]"
        @update:model-value="row[field.name] = String($event ?? '')"
      />
    </UiField>
    <UiField v-else-if="field.type === 'color'" :name="field.name" :label="labelOf(field)">
      <UiColorInput
        v-model="row[field.name] as string"
        :suggestions="field.suggestions"
        :hint="helpOf(field)"
        :disabled="!canEdit"
      />
    </UiField>
    <UiSwitch
      v-else-if="field.type === 'switch'"
      v-model="row[field.name] as boolean"
      :label="labelOf(field)"
      :description="helpOf(field)"
      :disabled="!canEdit"
    />
    <component
      :is="components.get(field.name)"
      v-else-if="field.type === 'component'"
      v-bind="componentProps(field)"
      :data="row"
      :screen="screen"
    />
  </template>
</template>
