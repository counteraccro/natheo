<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Sous-barre « Tableau » de Natheo-Editor, montrée quand le curseur est dans un tableau ; la suppression du tableau
 * est placée à droite
 */
import EditorGroupBar from '@admin/Editors/NatheoEditor/Parts/EditorGroupBar.vue';
import type { NatheoEditorView } from '@/ts/Admin/Editor/NatheoEditor/NatheoEditor.type';

defineProps<{ view: NatheoEditorView }>();
</script>

<template>
  <EditorGroupBar
    :view="view"
    group="table"
    icon="table"
    :label="view.t('admin_ui.natheo_editor.table_toolbar')"
    short
  />
</template>
