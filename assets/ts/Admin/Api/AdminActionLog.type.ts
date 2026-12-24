/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressources AdminActionLog et AdminActionLogFilterValues de l'API v2 (GET /admin/action_logs)
 */
import type { ScreenAuthor } from '@/ts/Admin/Screen/Screen.type';

export interface AdminActionLog {
  id: number;
  createdAt: string;
  /** Null une fois le compte supprimé */
  user: ScreenAuthor | null;
  /** Compte d'origine d'une action faite en se faisant passer pour user */
  impersonator: ScreenAuthor | null;
  module: string;
  action: string;
  /** Ressource de l'API concernée (AdminTag) */
  resource: string;
  resourceId: string | null;
  /** Libellé de l'élément au moment de l'action */
  label: string | null;
  ip: string | null;
  /** Champs modifiés (color, translations.en.label), null pour une action autre qu'une modification */
  changes: string[] | null;
}

export interface AdminActionLogFilterValues {
  users: ScreenAuthor[];
  modules: string[];
  actions: string[];
}
