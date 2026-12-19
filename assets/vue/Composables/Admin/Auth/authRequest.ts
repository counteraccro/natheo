/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Erreur d'un envoi des pages d'authentification, rangée par cas affiché
 */
import { violationsFrom, type ApiViolation } from '@ui';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';

export type AuthFailure =
  | { kind: 'violations'; violations: ApiViolation[] }
  | { kind: 'not_found' }
  | { kind: 'throttled' }
  | { kind: 'error' };

/**
 * @param error erreur levée par ApiClient
 */
export function authFailureOf(error: unknown): AuthFailure {
  if (!(error instanceof ApiError)) {
    return { kind: 'error' };
  }
  const violations = violationsFrom(error.body);
  if (error.status === 422 && violations.length > 0) {
    return { kind: 'violations', violations };
  }
  if (error.status === 404) {
    return { kind: 'not_found' };
  }
  if (error.status === 429) {
    return { kind: 'throttled' };
  }
  return { kind: 'error' };
}
