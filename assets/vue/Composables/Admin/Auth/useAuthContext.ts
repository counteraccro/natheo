/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Contexte des pages d'authentification : données de démarrage, traducteur, client de l'API sans token
 */
import { inject, type InjectionKey } from 'vue';
import { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import { createTranslator } from '@/vue/Composables/Admin/useTranslate';
import type { AdminAuthBootstrap, AuthContext } from '@/ts/Admin/Auth/AdminAuth.type';

export const AUTH_CONTEXT: InjectionKey<AuthContext> = Symbol('authContext');

/**
 * Crée le contexte ; les catalogues viennent tous avec la page
 * @param bootstrap
 */
export function createAuthContext(bootstrap: AdminAuthBootstrap): AuthContext {
  const translator = createTranslator(bootstrap.locale, bootstrap.messages, () =>
    Promise.reject(new Error('Catalogue absent'))
  );
  return {
    bootstrap,
    translator,
    t: translator.t,
    api: new ApiClient({ baseUrl: bootstrap.api, locale: bootstrap.locale }),
  };
}

export function useAuthContext(): AuthContext {
  const context = inject(AUTH_CONTEXT);
  if (context === undefined) {
    throw new Error('Contexte des pages d’authentification absent');
  }
  return context;
}
