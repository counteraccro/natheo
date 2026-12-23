/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressources AdminSiteStatistic et AdminSetupGuide de l'API v2 (/admin/site_statistics, /admin/setup_guide)
 */

/** Slugs de SiteStatistic */
export type AdminSiteStatisticId =
  'published_pages' | 'page_reads' | 'validated_comments' | 'pending_comments' | 'users';

export interface AdminSiteStatistic {
  id: AdminSiteStatisticId;
  value: number;
  /** Module qui donne la statistique */
  module: string;
}

/** Slugs de SetupCheck */
export type AdminSetupCheckId = 'site_name' | 'site_address' | 'site_open' | 'api_token';

export interface AdminSetupCheck {
  id: AdminSetupCheckId;
  ok: boolean;
  /** Noms des tokens d'API créés à l'installation encore présents */
  tokens: string[];
  /** L'utilisateur peut faire ce réglage */
  editable: boolean;
}

export interface AdminSetupGuide {
  dismissed: boolean;
  complete: boolean;
  checks: AdminSetupCheck[];
}
