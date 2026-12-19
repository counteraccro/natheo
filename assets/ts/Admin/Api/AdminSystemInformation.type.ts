/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Ressource des informations système de l'API v2
 */

export type AdminDatabasePlatform = 'mysql' | 'mariadb' | 'postgresql';

/** Moment où une commande est lancée sur le serveur */
export type AdminCommandUsage = 'schedule' | 'worker' | 'update' | 'install' | 'development';

export interface AdminInformationCommand {
  /** Ligne à passer à php bin/console */
  name: string;
  /** Rôle de la commande, dans la langue de l'interface */
  description: string;
  usage: AdminCommandUsage;
}

/** État de la commande messenger:consume, lastSeenAt vaut null si elle n'a jamais été lancée */
export interface AdminWorkerInformation {
  state: 'active' | 'stopped' | 'never_started';
  lastSeenAt: string | null;
  /** Vrai quand les visites traitent les tâches si la commande ne tourne pas */
  visitTasks: boolean;
}

/** GET /admin/system_information ; une limite vaut null quand elle est retirée, les tailles sont en octets */
export interface AdminSystemInformation {
  natheo: {
    version: string;
    symfonyVersion: string;
    environment: string;
    debug: boolean;
    siteUrl: string;
  };
  php: {
    version: string;
    memoryLimit: number | null;
    uploadMaxFilesize: number | null;
    postMaxSize: number | null;
    /** Plus grand fichier accepté, la plus petite des deux limites précédentes */
    uploadLimit: number | null;
    maxExecutionTime: number | null;
    extensions: string[];
  };
  webServer: string | null;
  database: {
    platform: AdminDatabasePlatform;
    serverVersion: string;
    host: string | null;
    port: number | null;
    name: string;
    tableCount: number;
    /** Lignes de toutes les tables, estimées par la base au-delà de 100 000 par table */
    rowCount: number;
    /** Taille des tables et de leurs index en octets */
    size: number;
  };
  commands: AdminInformationCommand[];
  worker: AdminWorkerInformation;
}
