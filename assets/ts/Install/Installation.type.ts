/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Installation : données de démarrage écrites par InstallationPageService et ressources de l'API v2
 */
import type { AdminCommandUsage } from '@/ts/Admin/Api/AdminSystemInformation.type';

export type InstallScreen = 'checks' | 'database' | 'site' | 'account' | 'install' | 'finished';

export type InstallStep = 'configuration' | 'schema' | 'data' | 'demo' | 'finish';

export type InstallDatabaseServer = 'mysql' | 'postgresql';

/** Commande à programmer sur le serveur */
export interface InstallCommand {
  line: string;
  description: string;
  usage: AdminCommandUsage;
}

export interface InstallLanguage {
  /** Nom de la langue dans cette langue */
  name: string;
  messages: Record<string, Record<string, string>>;
  commands: InstallCommand[];
  urls: { page: string; login: string };
}

export interface InstallBootstrap {
  locale: string;
  /** Préfixe de l'API v2 */
  api: string;
  /** Noms affichés des serveurs de base de données */
  databaseServers: Record<InstallDatabaseServer, string>;
  languages: Record<string, InstallLanguage>;
}

export interface InstallCheck {
  name: string;
  valid: boolean;
  title: string;
  detail: string;
}

/** GET /installation */
export interface InstallStatus {
  /** resumable : commencée dans ce navigateur ; undeclared : la base contient un site, sans NATHEO_INSTALLED */
  state: 'new' | 'resumable' | 'started' | 'undeclared';
  ready: boolean;
  checks: InstallCheck[];
  databaseServers: InstallDatabaseServer[];
  siteAddress: string;
}

export interface InstallDatabaseForm {
  server: InstallDatabaseServer;
  host: string;
  port: string | number;
  user: string;
  password: string;
  name: string;
}

export interface InstallSiteForm {
  name: string;
  locale: string;
  address: string;
}

export interface InstallAccountForm {
  login: string;
  email: string;
  password: string;
  confirmation: string;
}

/** POST /installation/database_check */
export interface InstallDatabaseResult {
  usable: boolean;
  status: string;
  /** Système et version du serveur, null sans connexion */
  server: string | null;
  message: string;
}

/** POST /installation/steps/… */
export interface InstallStepResult {
  step: InstallStep;
  token: string | null;
}

/** GET /installation/worker */
export interface InstallWorker {
  state: 'active' | 'stopped' | 'never_started';
  lastSeenAt: string | null;
}
