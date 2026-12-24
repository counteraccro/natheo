/**
 * @author Gourdon Aymeric
 * @version 1.6
 * Données de démarrage de l'application du back-office, lues dans la page (AdminAppBootstrapService)
 */

/** Access token de la session API du back-office et son expiration (ISO 8601) */
export interface AdminAccessToken {
  accessToken: string;
  expiresAt: string;
}

export interface AdminBootstrapApi extends AdminAccessToken {
  /** Préfixe de l'API v2 (/api/v2) */
  prefix: string;
  /** Adresse de renouvellement de l'access token */
  tokenUrl: string;
}

export interface AdminBootstrapUser {
  id: number;
  login: string;
  name: string;
  initials: string;
  email: string;
  avatar: string | null;
  /** Rôles atteignables par la hiérarchie des rôles (ROLE_ADMIN…) */
  roles: string[];
  /** Nom traduit du rôle le plus élevé */
  role: string;
  /** Nom de l'utilisateur d'origine pendant une usurpation */
  impersonating: string | null;
  /** Compte fondateur, seul à donner le rôle super administrateur */
  founder: boolean;
}

export interface AdminBootstrapUrls {
  dashboard: string;
  logout: string;
  impersonationExit: string | null;
  /** Édition d'une page, identifiant 0 à remplacer ; null quand le module Pages est masqué */
  pageEdit: string | null;
  /** Connexion en tant qu'un utilisateur, identifiant 0 à remplacer ; null quand le module Utilisateurs est masqué */
  impersonate: string | null;
  /** Dossier des fichiers de Swagger UI servis par API Platform ; null quand le module Documentation API est masqué */
  swaggerUi: string | null;
  /** Documentation publique de l'API ; null quand le module est masqué ou l'API fermée (api_open) */
  apiDocs: string | null;
}

export interface AdminBootstrapOptions {
  notifications: boolean;
  /** Confirmation avant de quitter un formulaire modifié */
  confirmLeave: boolean;
  itemsPerPage: number;
  /** Commentaires ouverts sur le site (comments_open) */
  openComment: boolean;
  /** Nouveaux commentaires en attente de validation (comment_moderation) */
  commentWaitValidation: boolean;
  /** Pages soumises à validation avant publication (page_validation) */
  pageValidation: boolean;
  media: AdminBootstrapMediaUpload;
  /** Dossier de la médiathèque où vont les images envoyées depuis un carrousel, dans la langue par défaut du site */
  carouselFolder: string;
  /** Suppression d'un compte selon les options du site : anonymisation, suppression, ou fermée (null) */
  userDeletion: 'anonymize' | 'delete' | null;
}

/** Notifications de l'utilisateur au chargement de la page */
export interface AdminBootstrapNotifications {
  unread: number;
  /** Jours après lesquels une notification lue est supprimée, 0 sans purge */
  purgeDays: number;
}

/** Fichiers acceptés par la médiathèque, tailles en octets */
export interface AdminBootstrapMediaUpload {
  extensions: string[];
  videoExtensions: string[];
  maxSize: number;
  videoMaxSize: number;
}

export interface AdminDebugUser {
  id: number;
  login: string;
  /** Nom traduit du rôle le plus élevé */
  role: string;
  avatar: string | null;
  url: string;
}

export interface AdminBootstrapDebug {
  php: string;
  env: string;
  database: string;
  branch: string | null;
  commit: string | null;
  commitDate: string | null;
  version: string;
  users: AdminDebugUser[];
}

/** Thème du back-office proposé à l'utilisateur */
export interface AdminBootstrapTheme {
  /** Identifiant du thème (natheo_studio) */
  id: string;
  /** Nom traduit */
  label: string;
}

/** Thème actif du site public, pour montrer le texte comme sur le site */
export interface AdminBootstrapSiteTheme {
  /** Identifiant (natheo_horizon), posé en data-front-theme */
  id: string;
  label: string;
  /** Classe du texte des blocs (nh-prose) */
  textClass: string;
  /** Feuille des couleurs, polices et texte du thème, null si le thème n'en a pas */
  stylesheet: string | null;
}

export interface AdminBootstrap {
  api: AdminBootstrapApi;
  locale: string;
  locales: string[];
  /** Langue par défaut du site, celle des champs traduits obligatoires */
  defaultLocale: string;
  /** /admin/<langue>/ */
  basePath: string;
  user: AdminBootstrapUser;
  /** url : option site_address une fois renseignée, sinon accueil de cette instance */
  site: { name: string; version: string; url: string; theme: AdminBootstrapSiteTheme | null };
  urls: AdminBootstrapUrls;
  options: AdminBootstrapOptions;
  notifications: AdminBootstrapNotifications;
  /** Thème de l'utilisateur, natheo_studio pour une valeur inconnue */
  theme: string;
  themes: AdminBootstrapTheme[];
  /** Messages bruts (ICU) par domaine */
  messages: Record<string, Record<string, string>>;
  /** Présent en environnement dev seulement */
  debug: AdminBootstrapDebug | null;
}
