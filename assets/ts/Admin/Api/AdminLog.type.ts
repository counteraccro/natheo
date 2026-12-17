/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressources AdminLogFile et AdminLogEntry de l'API v2 (GET /admin/log_files, /admin/log_files/{id}/entries)
 */

export type AdminLogChannel = 'app' | 'auth' | 'doctrine' | 'maintenance';

/** Groupe de niveaux du filtre des lignes */
export type AdminLogLevelGroup = 'error' | 'warning' | 'info' | 'debug';

export type AdminLogLevel = 'emergency' | 'alert' | 'critical' | 'error' | 'warning' | 'notice' | 'info' | 'debug';

export interface AdminLogFile {
  /** Chemin relatif à var/log en base64url */
  id: string;
  path: string;
  channel: AdminLogChannel;
  environment: string | null;
  /** Date AAAA-MM-JJ du nom du fichier, null sans date */
  date: string | null;
  size: number;
  updatedAt: string;
  /** Dans la lecture d'un fichier seulement */
  lineCount?: number;
  levelCounts?: Record<AdminLogLevelGroup, number> | null;
}

export interface AdminLogEntry {
  fileId: string;
  /** Numéro de la ligne dans le fichier */
  line: number;
  /** Null pour une ligne qui n'est pas au format JSON de Monolog */
  datetime: string | null;
  level: AdminLogLevel | null;
  channel: string | null;
  message: string;
  /** JSON mis en forme, null quand il est vide */
  context: string | null;
  extra: string | null;
}
