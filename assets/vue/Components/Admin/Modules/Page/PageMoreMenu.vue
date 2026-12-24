<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Menu « Plus » de l'éditeur de page : actions secondaires, puis suppression après un séparateur
 */
import { UiDropdown, UiDropdownItem, UiDropdownSeparator, type FloatingPlacement } from '@ui';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { PageActions } from '@/vue/Composables/Admin/Page/usePageActions';

defineProps<{ actions: PageActions; placement: FloatingPlacement }>();

const { t } = useAdminContext();
</script>

<template>
  <UiDropdown
    v-if="actions.secondary.value.length || actions.remove.value"
    :label="t('page.actions.more')"
    icon="dots"
    size="sm"
    :placement="placement"
  >
    <UiDropdownItem
      v-for="action in actions.secondary.value"
      :key="action.id"
      :icon="action.icon"
      :href="action.href"
      :target="action.href ? '_blank' : undefined"
      @select="action.run?.()"
    >
      {{ action.label }}
    </UiDropdownItem>
    <template v-if="actions.remove.value">
      <UiDropdownSeparator v-if="actions.secondary.value.length" />
      <UiDropdownItem
        icon="trash"
        danger
        :disabled="actions.remove.value.disabled"
        @select="actions.remove.value.run?.()"
      >
        {{ actions.remove.value.label }}
      </UiDropdownItem>
    </template>
  </UiDropdown>
</template>
