/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressources AdminSystemOption et AdminUserOption de l'API v2 : options système et options de l'utilisateur
 */

/** Type de valeur, qui choisit le champ */
export type AdminOptionType = 'text' | 'textarea' | 'code' | 'url' | 'email' | 'boolean' | 'choice' | 'datetime';

export interface AdminOptionCategory {
  id: string;
  title: string;
  description: string;
  /** Icône du registre de UiIcon */
  icon: string;
  position: number;
}

export interface AdminOptionChoice {
  value: string;
  label: string;
}

export interface AdminOptionTranslation {
  locale: string;
  value: string;
}

export interface AdminOption {
  /** Clé de l'option (site_name) */
  id: string;
  type: AdminOptionType;
  label: string;
  help: string | null;
  placeholder: string | null;
  required: boolean;
  /** Booléen pour une option oui / non, chaîne sinon, null pour une option traduisible */
  value: boolean | string | null;
  /** Textes par langue d'une option traduisible, langue par défaut en premier ; vide pour les autres */
  translations: AdminOptionTranslation[];
  /** Texte vide remplacé par le libellé du thème plutôt que par le texte de la langue par défaut */
  emptyFallback: boolean;
  choices: AdminOptionChoice[];
  category: AdminOptionCategory;
  permissions: { edit: boolean; disable: boolean; delete: boolean };
}

/** Valeur d'un champ : textes par langue pour une option traduisible */
export type AdminOptionValue = boolean | string | Record<string, string>;
