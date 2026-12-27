<script setup lang="ts" generic="T extends string | number | null, O extends ChoiceCardOption<T> = ChoiceCardOption<T>">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Choix d'une valeur sur des cartes à vignette (boutons radio natifs) : la vignette vient de l'emplacement thumbnail,
 * la grille des cartes de la classe posée sur le composant ; dans un UiField, reçoit son identifiant, son libellé,
 * son aide et ses erreurs
 */
import { computed } from 'vue';
import { useFieldControl, useFieldLabel } from '@/vue/Composables/Admin/Ui/useField';
import type { ChoiceCardOption, ChoiceCardsLayout, ChoiceCardsSize } from '@/ts/Admin/Ui/Form/UiChoiceCards.type';

const props = withDefaults(
  defineProps<{
    /** Options, rendues telles quelles à l'emplacement thumbnail */
    options: O[];
    modelValue?: T;
    layout?: ChoiceCardsLayout;
    size?: ChoiceCardsSize;
    /** Nom du groupe lu par les lecteurs d'écran, hors d'un UiField */
    label?: string;
    disabled?: boolean;
  }>(),
  { modelValue: undefined, layout: 'card', size: 'md', label: undefined }
);
const emit = defineEmits<{ 'update:modelValue': [T] }>();
defineSlots<{ thumbnail?(props: { option: O; selected: boolean }): unknown }>();
const control = useFieldControl();
const fieldLabel = useFieldLabel();

const BASE =
  'border border-line-strong bg-bg font-semibold has-checked:border-primary has-checked:shadow-[0_0_0_1px_var(--primary)] has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary has-enabled:cursor-pointer has-enabled:hover:border-field has-disabled:cursor-not-allowed has-disabled:not-has-checked:opacity-55';
const cardClass = computed(() => {
  if (props.layout === 'inline')
    return 'flex items-center gap-2.5 rounded-lg py-2 pr-2.5 pl-2 text-[13px] has-checked:bg-primary-soft has-checked:text-on-primary-soft';
  if (props.layout === 'icon') return 'grid h-10 w-[54px] place-items-center rounded-lg has-checked:bg-primary-soft';
  return props.size === 'sm'
    ? 'grid content-start gap-1.5 rounded-lg p-1.5 text-xs leading-tight'
    : 'grid content-start gap-2 rounded-xl px-2 pt-2 pb-2.5 text-[13px]';
});
</script>

<template>
  <div
    :id="control.id"
    role="radiogroup"
    :aria-label="fieldLabel ? undefined : label"
    :aria-labelledby="fieldLabel"
    :aria-describedby="control['aria-describedby']"
    :aria-invalid="control['aria-invalid']"
  >
    <label
      v-for="option in options"
      :key="option.value ?? ''"
      :class="[BASE, cardClass]"
      :title="layout === 'icon' ? option.label : undefined"
    >
      <input
        type="radio"
        class="sr-only"
        :name="`${control.id}-choice`"
        :value="option.value ?? ''"
        :checked="option.value === modelValue"
        :disabled="disabled || option.disabled"
        @change="emit('update:modelValue', option.value)"
      />
      <slot name="thumbnail" :option="option" :selected="option.value === modelValue" />
      <span v-if="layout === 'icon'" class="sr-only">{{ option.label }}</span>
      <span v-else-if="layout === 'inline'">{{ option.label }}</span>
      <span v-else class="flex items-center gap-1.5">
        <span
          v-if="option.value === modelValue"
          class="shrink-0 rounded-full bg-primary"
          :class="size === 'sm' ? 'size-1.5' : 'size-2'"
          aria-hidden="true"
        />
        {{ option.label }}
      </span>
      <small
        v-if="layout === 'card' && option.description"
        class="text-[12.5px] leading-snug font-normal text-fg-muted"
      >
        {{ option.description }}
      </small>
    </label>
  </div>
</template>
