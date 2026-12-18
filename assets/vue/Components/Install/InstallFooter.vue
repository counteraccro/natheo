<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Boutons d'un écran : retour à gauche, action principale à droite
 */
import { UiButton } from '@ui';
import { useInstallContext } from '@/vue/Composables/Install/useInstallContext';

defineProps<{ back?: boolean }>();
const { t, installation } = useInstallContext();
const { busy } = installation;
</script>

<template>
  <div class="mt-2.5 flex flex-wrap items-center gap-2.5 border-t border-line pt-5">
    <UiButton v-if="back" variant="ghost" class="h-10" :disabled="busy" @click="installation.back()">
      {{ t('installation.layout.button_back') }}
    </UiButton>
    <div class="ml-auto flex flex-wrap justify-end gap-2.5"><slot /></div>
  </div>
</template>
