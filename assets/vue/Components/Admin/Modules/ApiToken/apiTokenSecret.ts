/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Valeur d'un token créé ou régénéré, gardée jusqu'à la fermeture du dialogue qui l'affiche
 */
import { shallowRef } from 'vue';

export const pendingSecret = shallowRef<{ id: number; token: string } | null>(null);

/**
 * Valeur à afficher pour un token, null s'il n'en a pas
 * @param id
 */
export function secretOf(id: number | undefined): string | null {
  const secret = pendingSecret.value;
  return secret !== null && secret.id === id ? secret.token : null;
}
