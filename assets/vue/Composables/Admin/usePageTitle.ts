/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Déclare l'écran affiché à la barre du haut et à l'onglet du navigateur, le temps où il est monté
 */
import { computed, onBeforeUnmount, toRaw, watchEffect } from 'vue';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminPage } from '@/ts/Admin/App/AdminPage.type';

/**
 * @param source titre et icône de l'écran, relus à chaque changement
 */
export function usePageTitle(source: () => AdminPage): void {
  const { page } = useAdminContext();
  const current = computed(source);
  watchEffect(() => (page.value = current.value));
  // L'écran suivant a pu se déclarer avant ce démontage ; page garde un proxy de l'objet déclaré
  onBeforeUnmount(() => {
    if (toRaw(page.value) === current.value) page.value = null;
  });
}
