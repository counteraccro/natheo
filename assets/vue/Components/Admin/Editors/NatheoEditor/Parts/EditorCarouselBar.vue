<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Sous-barre « Carrousel » de Natheo-Editor, montrée quand un carrousel est sélectionné : changer, retirer à droite
 */
import EditorGroupBar from '@admin/Editors/NatheoEditor/Parts/EditorGroupBar.vue';
import type { NatheoEditorView } from '@/ts/Admin/Editor/NatheoEditor/NatheoEditor.type';

defineProps<{ view: NatheoEditorView }>();
</script>

<template>
  <EditorGroupBar
    :view="view"
    group="carousel"
    icon="carousel"
    :label="view.t('admin_ui.natheo_editor.carousel_toolbar')"
  />
</template>
