/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Ressource SiteOption de l'API v2 : options publiques du site
 */
import type { JsonLdResource } from '@/ts/Global/Api/Hydra.type';

export interface SiteOption extends JsonLdResource {
  key: string;
  value: boolean | string;
}

/** Options publiques par clé, booléens déjà typés par l'API */
export interface SiteOptions {
  site_name: string;
  site_address: string;
  site_theme: string;
  comments_open: boolean;
  footer_text: string;
  consent_enabled: boolean;
  /** Date ISO 8601 de la dernière demande de consentement, les choix antérieurs ne valent plus */
  consent_reset_at: string;
  /** Texte Markdown du bandeau de consentement */
  consent_text: string;
  consent_accept_label: string;
  consent_refuse_label: string;
  script_head: string;
  script_body_start: string;
  script_body_end: string;
  social_facebook_url: string;
  social_instagram_url: string;
  social_github_url: string;
  social_tiktok_url: string;
  social_linkedin_url: string;
  social_youtube_url: string;
  social_x_url: string;
  robots_noindex: boolean;
  robots_nofollow: boolean;
}
