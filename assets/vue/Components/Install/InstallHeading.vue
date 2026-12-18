<script setup lang="ts">
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Titre et introduction d'un écran ; le titre reçoit le focus quand l'écran change
 */
import { onMounted, ref, watch } from 'vue';
import { useInstallContext } from '@/vue/Composables/Install/useInstallContext';

const props = defineProps<{
  title: string;
  lead?: string;
  /** Change quand le contenu de l'écran est remplacé */ focusKey?: string;
}>();
const { installation } = useInstallContext();
const heading = ref<HTMLElement | null>(null);

const focus = (): void => {
  window.scrollTo(0, 0);
  heading.value?.focus({ preventScroll: true });
};

onMounted(() => {
  // Le premier affichage laisse le focus en haut de la page
  if (installation.status.value !== null) focus();
});
watch(() => props.focusKey, focus, { flush: 'post' });
</script>

<template>
  <h1
    ref="heading"
    tabindex="-1"
    class="m-0 text-[28px] leading-tight font-bold tracking-[-0.02em] outline-none max-[900px]:text-2xl"
  >
    {{ title }}
  </h1>
  <p class="mt-2.5 mb-7 max-w-[60ch] text-[15px] text-fg-muted">{{ lead }}</p>
</template>
