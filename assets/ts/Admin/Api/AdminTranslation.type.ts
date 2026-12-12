/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressources du module Traductions de l'API v2 (/admin/translation_domains, /admin/translation_sets)
 */
import type { ScreenAuthor } from '@/ts/Admin/Screen/Screen.type';

/** Compteurs d'un domaine dans une langue */
export interface AdminTranslationLocaleStatistic {
  locale: string;
  total: number;
  untranslated: number;
  overridden: number;
  orphan: number;
}

export interface AdminTranslationDomain {
  domain: string;
  /** Dans l'ordre des langues du site */
  locales: AdminTranslationLocaleStatistic[];
}

/** Traductions d'un domaine dans une langue, écrites en un lot avec If-Match */
export interface AdminTranslationSet extends AdminTranslationLocaleStatistic {
  domain: string;
  /** Langue des fichiers d'origine, dont les valeurs servent de référence */
  referenceLocale: string;
  updatedAt: string | null;
}

export type AdminTranslationMessageState = 'untranslated' | 'overridden' | 'orphan';

export interface AdminTranslationMessage {
  domain: string;
  locale: string;
  key: string;
  /** Valeur servie, null tant que la clé n'est pas traduite */
  value: string | null;
  /** Valeur des fichiers livrés */
  sourceValue: string | null;
  /** Valeur servie dans la langue de référence, null pour une orpheline */
  referenceValue: string | null;
  /** Paramètres ICU à garder */
  parameters: string[];
  untranslated: boolean;
  overridden: boolean;
  orphan: boolean;
  updatedAt: string | null;
  updatedBy: ScreenAuthor | null;
}
