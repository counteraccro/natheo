/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressources du gestionnaire SQL de l'API v2 : requêtes enregistrées, exécution, tables et colonnes de la base
 */
import type { ScreenAuthor } from '@/ts/Admin/Screen/Screen.type';
import type { CodeEditorDialect, CodeEditorTable } from '@/ts/Admin/Ui/Form/UiCodeEditor.type';

/** GET /admin/sql_queries */
export interface AdminSqlQuery {
  id: number;
  name: string;
  query: string;
  disabled: boolean;
  author: ScreenAuthor | null;
  createdAt: string | null;
  updatedAt: string | null;
  permissions: { edit: boolean; disable: boolean; delete: boolean };
}

/** POST /admin/sql_query_executions */
export interface AdminSqlQueryExecution {
  columns: string[];
  /** Une valeur texte ou null par colonne */
  rows: (string | null)[][];
  rowCount: number;
  /** Plus de 500 lignes : seules les 500 premières sont renvoyées */
  truncated: boolean;
  /** Durée en millisecondes */
  duration: number;
}

/** GET /admin/sql_query_schema */
export interface AdminSqlQuerySchema {
  platform: CodeEditorDialect;
  tables: CodeEditorTable[];
}
