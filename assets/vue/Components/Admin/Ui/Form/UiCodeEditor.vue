<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Éditeur de code SQL : coloration, complétion des tables et colonnes, Ctrl+Entrée ou Cmd+Entrée pour lancer ; CodeMirror est
 * chargé à la demande, une zone de texte le remplace s'il ne se charge pas
 */
import { computed, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue';
import UiAlert from '@admin/Ui/Feedback/UiAlert.vue';
import UiTextarea from '@admin/Ui/Form/UiTextarea.vue';
import { useFieldControl, useFieldLabel } from '@/vue/Composables/Admin/Ui/useField';
import { useUiLabels } from '@/vue/Composables/Admin/Ui/useUiLabels';
import { CONTROL_CLASSES } from '@/vue/Composables/Admin/Ui/controlClasses';
import type { CodeEditorDialect, CodeEditorHandle, CodeEditorTable } from '@/ts/Admin/Ui/Form/UiCodeEditor.type';

const props = withDefaults(
  defineProps<{
    dialect?: CodeEditorDialect;
    /** Tables et colonnes proposées pendant la saisie */
    tables?: CodeEditorTable[];
    placeholder?: string;
    /** Nom accessible quand l'éditeur n'est pas dans un UiField */
    label?: string;
  }>(),
  { dialect: 'mysql', tables: () => [], placeholder: '' }
);

const emit = defineEmits<{ run: [] }>();
const model = defineModel<string>({ default: '' });

const labels = useUiLabels();
const control = useFieldControl();
const labelledBy = useFieldLabel();
const host = ref<HTMLElement | null>(null);
const editor = shallowRef<CodeEditorHandle | null>(null);
const failed = ref(false);

const attributes = computed((): Record<string, string> => {
  const list: Record<string, string> = { id: control.value.id, 'aria-multiline': 'true' };
  if (labelledBy.value) list['aria-labelledby'] = labelledBy.value;
  else if (props.label) list['aria-label'] = props.label;
  if (control.value['aria-describedby']) list['aria-describedby'] = control.value['aria-describedby'];
  if (control.value['aria-invalid']) list['aria-invalid'] = 'true';
  if (control.value.required) list['aria-required'] = 'true';
  return list;
});

onMounted(async () => {
  try {
    const { createSqlCodeEditor } = await import('@/vue/Composables/Admin/Ui/sqlCodeEditor');
    if (host.value === null) return;
    editor.value = createSqlCodeEditor(host.value, {
      doc: model.value,
      dialect: props.dialect,
      tables: props.tables,
      placeholder: props.placeholder,
      attributes: attributes.value,
      onChange: (value) => (model.value = value),
      onRun: () => emit('run'),
    });
  } catch {
    failed.value = true;
  }
});
onBeforeUnmount(() => editor.value?.destroy());

watch(model, (value) => editor.value?.setDoc(value));
watch(
  () => [props.dialect, props.tables] as const,
  ([dialect, tables]) => editor.value?.setTables(dialect, tables)
);
watch(attributes, (value) => editor.value?.setAttributes(value));

defineExpose({
  /** Insère le texte au curseur, dans la zone de secours à sa fin */
  insert(text: string): void {
    if (editor.value) editor.value.insert(text);
    else model.value = model.value === '' ? text : `${model.value} ${text}`;
  },
  focus(): void {
    editor.value?.focus();
  },
});
</script>

<template>
  <template v-if="failed">
    <UiAlert variant="warning">{{ labels.codeEditor.loadError }}</UiAlert>
    <UiTextarea
      v-model="model"
      :rows="8"
      :placeholder="placeholder"
      :aria-label="labelledBy ? undefined : label"
      class="font-mono"
      spellcheck="false"
      @keydown.enter.ctrl.prevent="emit('run')"
      @keydown.enter.meta.prevent="emit('run')"
    />
  </template>
  <div v-else ref="host" class="min-w-0">
    <div v-if="!editor" :class="CONTROL_CLASSES" class="h-[222px] motion-safe:animate-pulse" aria-busy="true">
      <span class="sr-only">{{ labels.codeEditor.loading }}</span>
    </div>
  </div>
</template>
