<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Sous-barre « Vidéo » de Natheo-Editor, montrée quand une vidéo est sélectionnée : modifier, retirer à droite
 */
import EditorGroupBar from '@admin/Editors/NatheoEditor/Parts/EditorGroupBar.vue';
import type { NatheoEditorView } from '@/ts/Admin/Editor/NatheoEditor/NatheoEditor.type';

defineProps<{ view: NatheoEditorView }>();
</script>

<template>
  <EditorGroupBar :view="view" group="video" icon="video" :label="view.t('admin_ui.natheo_editor.video_toolbar')" />
</template>
