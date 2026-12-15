/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressources Base de données de l'API v2 : tables de la base et sauvegardes SQL
 */

/** GET /admin/database_tables */
export interface AdminDatabaseTable {
  name: string;
  rowCount: number;
  /** Taille en octets, index compris */
  size: number;
}

export interface AdminDatabaseColumn {
  name: string;
  type: string;
  nullable: boolean;
  default: string | null;
  key: 'primary' | 'unique' | 'index' | null;
}

/** GET /admin/database_tables/{name} */
export interface AdminDatabaseTableDetail {
  name: string;
  columns: AdminDatabaseColumn[];
}

/** GET /admin/database_backups ; id = nom du fichier */
export interface AdminDatabaseBackup {
  id: string;
  size: number;
  createdAt: string;
}

export type AdminDatabaseBackupContent = 'structure' | 'data' | 'all';
