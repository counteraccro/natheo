<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Bouton d'une action de l'éditeur de page : envoi du formulaire, lien dans un nouvel onglet ou action
 */
import { UiButton } from '@ui';
import type { PageAction } from '@/vue/Composables/Admin/Page/usePageActions';

defineProps<{ action: PageAction; formId: string }>();
</script>

<template>
  <UiButton
    v-if="action.submit"
    type="submit"
    :form="formId"
    size="sm"
    :variant="action.variant"
    :icon="action.icon"
    :loading="action.loading"
    :disabled="action.disabled"
  >
    {{ action.label }}
  </UiButton>
  <UiButton
    v-else-if="action.href"
    size="sm"
    :variant="action.variant"
    :icon="action.icon"
    :href="action.href"
    target="_blank"
    rel="noopener"
  >
    {{ action.label }}
  </UiButton>
  <UiButton
    v-else
    size="sm"
    :variant="action.variant"
    :icon="action.icon"
    :loading="action.loading"
    :disabled="action.disabled"
    @click="action.run?.()"
  >
    {{ action.label }}
  </UiButton>
</template>
