/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Erreur d'un appel à l'API montrée dans une notification
 */
import { notify } from '@/vue/Composables/Global/toast';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';

/**
 * Erreur de l'API, ou erreur réseau pour toute autre exception
 * @param caught
 */
export function toApiError(caught: unknown): ApiError {
  return caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
}

/**
 * Notifie l'erreur avec son titre et son détail
 * @param caught
 * @returns l'erreur lue, pour son statut ou son corps
 */
export function notifyApiError(caught: unknown): ApiError {
  const error = toApiError(caught);
  notify('danger', error.title, error.detail ?? undefined);
  return error;
}
