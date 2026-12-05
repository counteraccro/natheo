<script setup lang="ts" generic="T extends string | number">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Choix d'une valeur parmi quelques options côte à côte (role="radiogroup") : un seul arrêt de tabulation, flèches,
 * Début et Fin pour changer de choix ; dans un UiField, reçoit son identifiant, son libellé, son aide et ses erreurs
 */
import { computed } from 'vue';
import UiIcon from '@/vue/Components/Global/Ui/UiIcon.vue';
import { useFieldControl, useFieldLabel } from '@/vue/Composables/Admin/Ui/useField';
import type { SegmentedOption } from '@/ts/Admin/Ui/Form/UiSegmentedControl.type';

const props = defineProps<{
  options: SegmentedOption<T>[];
  modelValue?: T;
  /** Nom du groupe lu par les lecteurs d'écran, hors d'un UiField */
  label?: string;
  disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [T] }>();
const control = useFieldControl();
const fieldLabel = useFieldLabel();
const buttons: HTMLButtonElement[] = [];

const enabled = (option: SegmentedOption<T>): boolean => !props.disabled && !option.disabled;
const selectedIndex = computed(() => props.options.findIndex((option) => option.value === props.modelValue));
/** Option qui reçoit la tabulation : la choisie, sinon la première disponible */
const tabStop = computed(() =>
  selectedIndex.value >= 0 && enabled(props.options[selectedIndex.value])
    ? selectedIndex.value
    : props.options.findIndex(enabled)
);

// Événement change comme un champ natif, pour que le UiField parent efface ses erreurs
const choose = (index: number): void => {
  const option = props.options[index];
  if (!option || !enabled(option) || option.value === props.modelValue) return;
  emit('update:modelValue', option.value);
  buttons[index]?.dispatchEvent(new Event('change', { bubbles: true }));
};

const STEPS: Record<string, number> = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };

const move = (event: KeyboardEvent, from: number): void => {
  const count = props.options.length;
  const candidates =
    event.key === 'Home'
      ? [...Array(count).keys()]
      : event.key === 'End'
        ? [...Array(count).keys()].reverse()
        : event.key in STEPS
          ? Array.from({ length: count - 1 }, (_, i) => (from + STEPS[event.key] * (i + 1) + count * count) % count)
          : null;
  if (candidates === null) return;
  event.preventDefault();
  const target = candidates.find((index) => enabled(props.options[index]));
  if (target === undefined) return;
  choose(target);
  buttons[target]?.focus();
};
</script>

<template>
  <div
    :id="control.id"
    role="radiogroup"
    :aria-label="fieldLabel ? undefined : label"
    :aria-labelledby="fieldLabel"
    :aria-describedby="control['aria-describedby']"
    :aria-invalid="control['aria-invalid']"
    :aria-disabled="disabled || undefined"
    class="inline-flex w-fit max-w-full flex-wrap gap-0.5 rounded-[9px] bg-surface p-[3px]"
  >
    <button
      v-for="(option, index) in options"
      :ref="(element) => (buttons[index] = element as HTMLButtonElement)"
      :key="option.value"
      type="button"
      role="radio"
      :aria-checked="option.value === modelValue"
      :tabindex="index === tabStop ? 0 : -1"
      :disabled="!enabled(option)"
      class="ui-ring inline-flex h-[30px] items-center gap-1.5 rounded-[7px] border-0 px-3 text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-55"
      :class="
        option.value === modelValue
          ? 'bg-bg text-fg shadow-[var(--panel-shadow),0_0_0_1px_var(--line)]'
          : 'bg-transparent text-fg-muted enabled:cursor-pointer enabled:hover:text-fg'
      "
      @click="choose(index)"
      @keydown="move($event, index)"
    >
      <UiIcon v-if="option.icon" :name="option.icon" class="size-4" />
      {{ option.label }}
    </button>
  </div>
</template>
