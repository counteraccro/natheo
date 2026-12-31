<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Natheo-Editor dans une page du site en édition, à charger à la demande : styles limités à .natheo-admin, texte au
 * style du thème, infobulles et menus rendus dans leur propre conteneur
 */
import '@/styles/app_site_editor.css';
import { defineAsyncComponent, onUnmounted, provide, type Component } from 'vue';
import { buildUiLabels, provideUiLabels } from '@ui';
import { EDITOR_CONTEXT } from '@/vue/Composables/Admin/useAdminContext';
import { SITE_EDITOR } from '@/vue/Composables/Admin/Editor/NatheoEditor/siteEditor';
import { OVERLAY_TARGET } from '@/vue/Composables/Admin/Ui/overlayTarget';
import { DEFAULT_ADMIN_THEME } from '@/vue/Composables/Admin/loadAdminTheme';
import { useFrontContext } from '@/vue/Composables/Front/useFrontContext';
import { usePageEditing } from '@/vue/Composables/Front/Edit/usePageEditing';

const props = withDefaults(
  defineProps<{
    modelValue: string;
    /** Identifiant de la zone de saisie */
    id: string;
    label?: string;
    labelledBy?: string;
    describedBy?: string;
    lang?: string;
    placeholder?: string;
    invalid?: boolean;
    readonly?: boolean;
    /** Hauteur minimale en lignes */
    rows?: number;
    /** Rendu propre au thème, qui reçoit NatheoEditorRenderProps */
    render?: Component;
  }>(),
  { invalid: false, readonly: false, rows: 6 }
);
const emit = defineEmits<{ 'update:modelValue': [value: string] }>();

const { datas } = useFrontContext();
const editing = usePageEditing().value;
if (editing === null || !editing.ready.value || datas.edit === null) {
  throw new Error('SiteTextEditor monté avant la fin du chargement de startPageEditing()');
}
const NatheoEditor = defineAsyncComponent(() => import('@admin/Editors/NatheoEditor/NatheoEditor.vue'));

const overlay = document.createElement('div');
overlay.className = 'natheo-admin';
document.body.append(overlay);
onUnmounted(() => overlay.remove());

provide(EDITOR_CONTEXT, editing.context);
provide(OVERLAY_TARGET, overlay);
provide(SITE_EDITOR, {
  theme: document.documentElement.dataset.frontTheme ?? '',
  textClass: datas.edit.textClass,
  render: props.render,
});
provideUiLabels(buildUiLabels(editing.t));
</script>

<template>
  <div class="natheo-admin">
    <NatheoEditor
      :id="id"
      :model-value="modelValue"
      preset="full"
      :keywords="[]"
      :label="label"
      :labelled-by="labelledBy"
      :described-by="describedBy"
      :lang="lang"
      :placeholder="placeholder"
      :invalid="invalid"
      :readonly="readonly"
      :rows="rows"
      :required="false"
      :disabled="false"
      :theme="DEFAULT_ADMIN_THEME"
      @update:model-value="emit('update:modelValue', $event)"
    />
  </div>
</template>
