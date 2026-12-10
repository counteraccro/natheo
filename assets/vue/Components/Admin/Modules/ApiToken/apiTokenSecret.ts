/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Valeur d'un token créé, gardée le temps d'ouvrir sa fiche qui l'affiche une fois
 */
import { shallowRef } from 'vue';

export const pendingSecret = shallowRef<{ id: number; token: string } | null>(null);

/**
 * Prend la valeur gardée pour un token, une seule fois
 * @param id
 */
export function takeSecret(id: number): string | null {
  const secret = pendingSecret.value;
  if (secret === null || secret.id !== id) return null;
  pendingSecret.value = null;
  return secret.token;
}
