<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Sous-barre « Image » de Natheo-Editor, montrée quand une image est sélectionnée : taille, alignement et fenêtre de
 * l'image placée à droite
 */
import { computed } from 'vue';
import { UiIcon } from '@ui';
import EditorButton from '@admin/Editors/NatheoEditor/Parts/EditorButton.vue';
import { useRovingToolbar } from '@/vue/Composables/Admin/Editor/NatheoEditor/useRovingToolbar';
import type { NatheoEditorView } from '@/ts/Admin/Editor/NatheoEditor/NatheoEditor.type';

const props = defineProps<{ view: NatheoEditorView }>();
const sizes = computed(() => (props.view.source.value ? [] : props.view.group('imageSize')));
const aligns = computed(() => (props.view.source.value ? [] : props.view.group('imageAlign')));
const edit = computed(() => props.view.commands.value.find((command) => command.id === 'image') ?? null);
const { onFocusin, onKeydown } = useRovingToolbar();
</script>

<template>
  <div
    v-if="sizes.length || aligns.length"
    role="toolbar"
    :aria-label="view.t('admin_ui.natheo_editor.image_toolbar')"
    :aria-controls="view.props.id"
    class="flex flex-wrap items-center gap-0.5 border-b border-line bg-surface px-1.5 py-1"
    @focusin="onFocusin"
    @keydown="onKeydown"
  >
    <span class="mr-2 ml-1 inline-flex items-center gap-1.5 text-[12.5px] font-semibold text-fg-subtle">
      <UiIcon name="image" class="size-4" />
      {{ view.t('admin_ui.natheo_editor.image_toolbar') }}
    </span>
    <button
      v-for="command in sizes"
      :key="command.id"
      type="button"
      :aria-pressed="view.isActive(command)"
      :aria-disabled="view.isEnabled(command) ? undefined : true"
      class="inline-flex h-8 cursor-pointer items-center rounded-[7px] border-0 bg-transparent px-2 text-[12.5px] font-semibold text-fg-muted hover:bg-bg hover:text-fg aria-pressed:bg-primary-soft aria-pressed:text-on-primary-soft aria-disabled:cursor-default aria-disabled:opacity-40"
      @mousedown.prevent
      @click="view.isEnabled(command) && view.run(command)"
    >
      {{ view.label(command) }}
    </button>
    <span class="mx-1 h-5 w-px bg-line" aria-hidden="true" />
    <EditorButton v-for="command in aligns" :key="command.id" :view="view" :command="command" />
    <button
      v-if="edit"
      type="button"
      :aria-disabled="view.isEnabled(edit) ? undefined : true"
      class="ml-auto inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-[7px] border-0 bg-transparent px-2 text-[12.5px] font-semibold text-fg-muted hover:bg-bg hover:text-fg aria-disabled:cursor-default aria-disabled:opacity-40"
      @mousedown.prevent
      @click="view.isEnabled(edit) && view.run(edit)"
    >
      <UiIcon name="edit" class="size-4" />
      {{ view.t('admin_ui.natheo_editor.image_edit') }}
    </button>
  </div>
</template>
