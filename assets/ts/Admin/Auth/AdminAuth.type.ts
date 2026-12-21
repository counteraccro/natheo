/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Données de démarrage des pages d'authentification, écrites par AuthPageService
 */
import type { Translator } from '@/vue/Composables/Admin/useTranslate';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';

export type AuthScreen = 'login' | 'forgot' | 'password' | 'expired';

export interface AdminAuthLogin {
  csrfToken: string;
  lastUsername: string;
  /** Message de la dernière tentative refusée */
  error: string | null;
  /** Minutes avant une nouvelle tentative, null sans blocage */
  throttled: number | null;
  passwordChanged: boolean;
  /** Login de la session déjà ouverte */
  connectedAs: string | null;
}

export interface AdminAuthPassword {
  key: string;
  login: string;
  /** Premier mot de passe d'un compte créé par un administrateur */
  isNew: boolean;
}

export interface AdminAuthBootstrap {
  screen: AuthScreen;
  locale: string;
  /** Préfixe de l'API v2 */
  api: string;
  /** url : option site_address une fois renseignée, sinon accueil de cette instance */
  site: { name: string; url: string };
  urls: { login: string; forgot: string; logout: string };
  /** Durée de validité d'un lien, en minutes */
  resetLifetime: number;
  messages: Record<string, Record<string, string>>;
  login: AdminAuthLogin | null;
  password: AdminAuthPassword | null;
}

export interface AuthContext {
  bootstrap: AdminAuthBootstrap;
  translator: Translator;
  t: Translator['t'];
  api: ApiClient;
}
