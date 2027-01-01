/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Édition de la page affichée : entrée dans le mode édition et édition en cours. Le code de l'éditeur est dans
 * startPageEditing(), à charger à la demande
 */
import { computed, type ComputedRef, type ShallowRef } from 'vue';
import { useEditLink } from '@/vue/Composables/Front/useEditLink';
import { useFrontContext } from '@/vue/Composables/Front/useFrontContext';
import type { PageEditing } from '@/ts/Front/PageEditing.type';

/** Édition en cours, null hors du mode édition ou avant son démarrage */
export function usePageEditing(): ShallowRef<PageEditing | null> {
  return useFrontContext().editing;
}

/** Adresse qui ouvre la page affichée en édition, null sans droit de modification */
export function useEditModeUrl(): ComputedRef<string | null> {
  const editLink = useEditLink();
  return computed(() => (editLink.value === null ? null : `${window.location.pathname}?edit=1`));
}
