<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Dépôt de fichiers : zone avec bouton, ou calque posé sur le contenu du slot pendant le glisser ; la cible survolée
 * porte l'attribut data-drop-active ; open() ouvre la fenêtre de choix des fichiers
 */
import { computed, ref, useSlots, watch } from 'vue';
import UiIcon from '@/vue/Components/Global/Ui/UiIcon.vue';
import UiButton from '@admin/Ui/Form/UiButton.vue';
import { useUiLabels } from '@/vue/Composables/Admin/Ui/useUiLabels';
import type { FileDropPayload } from '@/ts/Admin/Ui/Form/UiFileDrop.type';

const props = withDefaults(
  defineProps<{
    /** Types proposés par la fenêtre de choix (attribut accept) */
    accept?: string;
    multiple?: boolean;
    disabled?: boolean;
    /** Types et tailles acceptés, affichés sous le texte */
    hint?: string;
    /** Sélecteur des éléments du contenu qui deviennent la cible du dépôt sous le pointeur */
    targetSelector?: string;
  }>(),
  { multiple: true }
);

const emit = defineEmits<{ files: [payload: FileDropPayload] }>();

defineSlots<{
  default?: () => unknown;
  overlay?: (props: { target: HTMLElement | null }) => unknown;
}>();

const slots = useSlots();
const labels = useUiLabels();
const input = ref<HTMLInputElement | null>(null);
const root = ref<HTMLElement | null>(null);
const over = ref(false);
const target = ref<HTMLElement | null>(null);
let depth = 0;

const covering = computed(() => Boolean(slots.default));

watch(target, (element, previous) => {
  previous?.removeAttribute('data-drop-active');
  element?.setAttribute('data-drop-active', '');
});

/** Un glisser venu du bureau porte des fichiers, pas un élément de la page */
const carriesFiles = (event: DragEvent): boolean => Boolean(event.dataTransfer?.types.includes('Files'));

function targetOf(event: DragEvent): HTMLElement | null {
  if (!props.targetSelector || !(event.target instanceof Element)) {
    return null;
  }
  const element = event.target.closest<HTMLElement>(props.targetSelector);
  return element && root.value?.contains(element) ? element : null;
}

function reset(): void {
  depth = 0;
  over.value = false;
  target.value = null;
}

function onDragEnter(event: DragEvent): void {
  if (props.disabled || !carriesFiles(event)) {
    return;
  }
  depth++;
  over.value = true;
}

function onDragOver(event: DragEvent): void {
  if (props.disabled || !carriesFiles(event)) {
    return;
  }
  event.preventDefault();
  if (event.dataTransfer) {
    event.dataTransfer.dropEffect = 'copy';
  }
  target.value = targetOf(event);
}

function onDragLeave(event: DragEvent): void {
  if (!over.value || !carriesFiles(event)) {
    return;
  }
  depth = Math.max(0, depth - 1);
  if (depth === 0) {
    reset();
  }
}

function onDrop(event: DragEvent): void {
  if (props.disabled || !carriesFiles(event)) {
    return;
  }
  event.preventDefault();
  const dropTarget = targetOf(event);
  reset();
  const files = Array.from(event.dataTransfer?.files ?? []);
  if (files.length) {
    emit('files', { files: props.multiple ? files : files.slice(0, 1), target: dropTarget });
  }
}

function onChoose(): void {
  const files = Array.from(input.value?.files ?? []);
  if (input.value) {
    input.value.value = '';
  }
  if (files.length) {
    emit('files', { files, target: null });
  }
}

/**
 * Ouvre la fenêtre de choix des fichiers
 */
function open(): void {
  if (!props.disabled) {
    input.value?.click();
  }
}

defineExpose({ open });
</script>

<template>
  <div
    ref="root"
    class="relative"
    :class="
      !covering && [
        'flex flex-col items-center gap-2 rounded-xl border-2 border-dashed px-5 py-8 text-center transition-colors',
        over ? 'border-primary bg-primary-soft text-on-primary-soft' : 'border-line-strong bg-bg text-fg-muted',
        disabled && 'opacity-60',
      ]
    "
    @dragenter="onDragEnter"
    @dragover="onDragOver"
    @dragleave="onDragLeave"
    @drop="onDrop"
  >
    <input
      ref="input"
      type="file"
      hidden
      tabindex="-1"
      :accept="accept"
      :multiple="multiple"
      :disabled="disabled"
      @change="onChoose"
    />

    <template v-if="covering">
      <slot />
      <div
        v-if="over"
        class="pointer-events-none absolute inset-2.5 z-10 grid place-items-center rounded-[14px] border-2 border-dashed text-center"
        :class="target ? 'border-transparent' : 'border-primary bg-primary-soft/55'"
        aria-hidden="true"
      >
        <div class="rounded-xl bg-bg px-5 py-3.5 text-[15px] font-[650] text-on-primary-soft shadow-lg">
          <UiIcon name="upload" class="mx-auto mb-2.5 size-10" />
          <slot name="overlay" :target="target">{{ labels.fileDrop.drop }}</slot>
          <small v-if="hint" class="mt-1 block text-[13px] font-medium text-fg-muted">{{ hint }}</small>
        </div>
      </div>
    </template>

    <template v-else>
      <UiIcon name="upload" class="size-8" />
      <p class="m-0 font-[650] text-fg">{{ over ? labels.fileDrop.drop : labels.fileDrop.zone }}</p>
      <UiButton size="sm" icon="upload" :disabled="disabled" @click="open">{{ labels.fileDrop.choose }}</UiButton>
      <p v-if="hint" class="m-0 text-[13px]">{{ hint }}</p>
    </template>
  </div>
</template>
