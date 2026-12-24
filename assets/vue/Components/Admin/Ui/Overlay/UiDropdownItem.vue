<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.2
 * Élément d'un UiDropdown : action, lien, case (menuitemcheckbox) ou choix unique (menuitemradio)
 */
import { computed, inject } from 'vue';
import UiIcon from '@/vue/Components/Global/Ui/UiIcon.vue';
import { DROPDOWN, MENU_ITEM_CLASSES } from '@/vue/Composables/Admin/Ui/dropdownContext';
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';
import type { DropdownItemType } from '@/ts/Admin/Ui/Overlay/UiDropdown.type';

const props = withDefaults(
  defineProps<{
    icon?: IconName;
    /** Tracé SVG reçu de l'API (entrée du menu), à la place d'une icône du registre */
    iconPath?: string;
    href?: string;
    /** Cible du lien : _blank ouvre un nouvel onglet */
    target?: '_blank' | '_self';
    danger?: boolean;
    disabled?: boolean;
    type?: DropdownItemType;
    checked?: boolean;
    shortcut?: string;
  }>(),
  { type: 'item' }
);
const emit = defineEmits<{ select: [] }>();
const menu = inject(DROPDOWN, null);

const role = computed(() => ({ item: 'menuitem', checkbox: 'menuitemcheckbox', radio: 'menuitemradio' })[props.type]);

const select = (event: Event): void => {
  if (props.disabled) {
    event.preventDefault();
    return;
  }
  emit('select');
  // Une case reste ouverte pour en cocher plusieurs
  // Un lien ouvert dans un autre onglet laisse la page en place : le focus revient au bouton
  if (props.type !== 'checkbox') menu?.close(!props.href || props.target === '_blank');
};
</script>

<template>
  <component
    :is="href && !disabled ? 'a' : 'button'"
    :href="href && !disabled ? href : undefined"
    :target="href && !disabled ? target : undefined"
    :rel="href && !disabled && target === '_blank' ? 'noopener' : undefined"
    :type="href ? undefined : 'button'"
    :role="role"
    tabindex="-1"
    :aria-checked="type === 'item' ? undefined : checked"
    :aria-disabled="disabled || undefined"
    :class="[MENU_ITEM_CLASSES, danger && 'text-danger hover:bg-danger-soft focus:bg-danger-soft']"
    @click="select"
    @keydown.space.prevent="select"
  >
    <UiIcon
      v-if="type !== 'item'"
      name="check"
      class="size-4 text-primary"
      :class="checked ? 'visible' : 'invisible'"
    />
    <UiIcon
      v-else-if="icon || iconPath"
      :name="icon"
      :path="iconPath"
      class="size-4"
      :class="danger ? 'text-danger' : 'text-fg-subtle'"
    />
    <span class="flex-1"><slot /></span>
    <kbd v-if="shortcut" class="ml-auto font-sans text-xs text-fg-subtle">{{ shortcut }}</kbd>
  </component>
</template>
