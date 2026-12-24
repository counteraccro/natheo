/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressources des options avancées de l'API v2
 */

/** GET /admin/advanced_options */
export interface AdminAdvancedOptions {
  environment: string;
  debug: boolean;
  environmentEditable: boolean;
  resetDataAllowed: boolean;
  resetDatabaseAllowed: boolean;
  databaseName: string;
}

export type AdminAdvancedOptionActionName = 'switch_environment' | 'reset_data' | 'reset_database';

/** POST /admin/advanced_option_actions */
export interface AdminAdvancedOptionAction {
  action: AdminAdvancedOptionActionName;
  /** Adresse à ouvrir ensuite, null pour rester sur l'écran */
  redirect: string | null;
}
