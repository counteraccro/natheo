<script setup lang="ts" generic="V extends string | number">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Liste à recherche (motif ARIA combobox) : résultats chargés par la fonction du module, résultat actif au clavier,
 * résultats non sélectionnables affichés avec leur raison, nombre de résultats annoncé ; émet le résultat choisi et
 * vide la saisie
 */
import { computed, useId } from 'vue';
import UiIcon from '@/vue/Components/Global/Ui/UiIcon.vue';
import UiBadge from '@admin/Ui/Display/UiBadge.vue';
import { CONTROL_CLASSES } from '@/vue/Composables/Admin/Ui/controlClasses';
import { COMBOBOX_DELAY, useCombobox } from '@/vue/Composables/Admin/Ui/useCombobox';
import { useFieldControl } from '@/vue/Composables/Admin/Ui/useField';
import { useUiLabels } from '@/vue/Composables/Admin/Ui/useUiLabels';
import type { ComboboxOption, ComboboxSearch } from '@/ts/Admin/Ui/Form/UiCombobox.type';

defineOptions({ inheritAttrs: false });

const props = withDefaults(
  defineProps<{
    search: ComboboxSearch<V>;
    placeholder?: string;
    disabled?: boolean;
    /** Texte d'une recherche sans résultat */
    emptyText?: string;
    delay?: number;
  }>(),
  { delay: COMBOBOX_DELAY }
);
const emit = defineEmits<{ select: [option: ComboboxOption<V>] }>();
defineSlots<{ option?(props: { option: ComboboxOption<V>; active: boolean }): unknown }>();

const labels = useUiLabels();
const control = useFieldControl();
const listId = `ui-combobox-${useId()}`;
const optionId = (index: number): string => `${listId}-${index}`;
const box = useCombobox<V>(
  () => props.search,
  (option) => emit('select', option),
  props.delay
);
const { term, open, options, active, loading, failed } = box;

const activeId = computed(() => (open.value && active.value >= 0 ? optionId(active.value) : undefined));
const status = computed(() => {
  if (!open.value || loading.value) return '';
  return failed.value ? labels.combobox.error : labels.combobox.results(options.value.length);
});

const onKeydown = (event: KeyboardEvent): void => {
  switch (event.key) {
    case 'ArrowDown':
    case 'ArrowUp':
      event.preventDefault();
      box.move(event.key === 'ArrowDown' ? 1 : -1);
      break;
    case 'Home':
    case 'End':
      if (!open.value) return;
      event.preventDefault();
      box.edge(event.key === 'End');
      break;
    case 'Enter':
      // Jamais d'envoi du formulaire depuis la recherche
      event.preventDefault();
      box.choose();
      break;
    case 'Escape':
      if (open.value) {
        event.stopPropagation();
        box.close();
      } else {
        term.value = '';
      }
      break;
  }
};
</script>

<template>
  <div class="relative">
    <UiIcon
      name="search"
      class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-fg-subtle"
      aria-hidden="true"
    />
    <input
      v-bind="{ ...control, ...$attrs }"
      :value="term"
      type="text"
      role="combobox"
      autocomplete="off"
      aria-autocomplete="list"
      :aria-expanded="open"
      :aria-controls="listId"
      :aria-activedescendant="activeId"
      :placeholder="placeholder"
      :disabled="disabled"
      :class="[CONTROL_CLASSES, 'h-9 pr-3 pl-9']"
      @input="box.input(($event.target as HTMLInputElement).value)"
      @click="open || box.show()"
      @keydown="onKeydown"
      @blur="box.close()"
    />
    <ul
      v-show="open"
      :id="listId"
      role="listbox"
      class="absolute inset-x-0 top-[calc(100%+4px)] z-30 m-0 max-h-80 list-none overflow-auto rounded-md bg-raised p-1.5 text-fg shadow-overlay"
    >
      <li v-if="loading" class="px-3 py-2.5 text-sm text-fg-subtle">{{ labels.combobox.loading }}</li>
      <li v-else-if="failed" class="px-3 py-2.5 text-sm text-danger">{{ labels.combobox.error }}</li>
      <li v-else-if="options.length === 0" class="px-3 py-2.5 text-sm text-fg-subtle">
        {{ emptyText ?? labels.combobox.empty }}
      </li>
      <template v-else>
        <li
          v-for="(option, index) in options"
          :id="optionId(index)"
          :key="option.value"
          role="option"
          :aria-selected="index === active"
          :aria-disabled="option.disabled || undefined"
          class="flex items-start gap-2.5 rounded-sm px-2.5 py-2"
          :class="[index === active ? 'bg-surface' : '', option.disabled ? 'cursor-not-allowed' : 'cursor-pointer']"
          @mousedown.prevent
          @mousemove="active = index"
          @click="box.choose(index)"
        >
          <slot name="option" :option="option" :active="index === active">
            <span
              v-if="option.color"
              class="mt-1.5 size-2.5 shrink-0 rounded-full"
              :style="{ backgroundColor: option.color }"
              aria-hidden="true"
            ></span>
            <span class="grid min-w-0 flex-1 gap-px">
              <span class="font-semibold" :class="option.disabled ? 'text-fg-subtle' : 'text-fg'">
                {{ option.label }}
              </span>
              <span v-if="option.description" class="text-[12.5px] [overflow-wrap:anywhere] text-fg-subtle">
                {{ option.description }}
              </span>
              <span
                v-if="option.note"
                class="mt-0.5 flex items-start gap-1.5 text-[12.5px]"
                :class="option.disabled ? 'text-warning' : 'text-fg-muted'"
              >
                <UiIcon :name="option.disabled ? 'lock' : 'info'" class="mt-0.5 size-[13px] shrink-0" />
                {{ option.note }}
              </span>
            </span>
            <UiBadge v-if="option.badge" :tone="option.badge.tone">{{ option.badge.label }}</UiBadge>
          </slot>
        </li>
      </template>
    </ul>
    <p class="sr-only" role="status">{{ status }}</p>
  </div>
</template>
