/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource des informations système de l'API v2
 */

export type AdminDatabasePlatform = 'mysql' | 'mariadb' | 'postgresql';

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
}
