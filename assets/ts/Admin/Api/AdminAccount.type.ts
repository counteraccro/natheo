/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressources du compte de l'utilisateur de la session (GET /admin/account, GET /admin/user_options)
 */
import type { AdminUserRole } from '@/ts/Admin/Api/AdminUser.type';

export interface AdminAccount {
  id: number;
  email: string;
  login: string;
  firstname: string | null;
  lastname: string | null;
  /** Présentation affichée sur le site selon le thème */
  description: string | null;
  role: AdminUserRole;
  founder: boolean;
  avatar: string | null;
  /** Connexion en cours au back-office */
  lastLoginAt: string | null;
  createdAt: string | null;
  updatedAt: string | null;
  /** disable et delete : fermeture du compte permise */
  permissions: { edit: boolean; disable: boolean; delete: boolean };
}

/** Champs du profil modifiés par PATCH /admin/account */
export type AdminAccountProfile = Pick<AdminAccount, 'login' | 'firstname' | 'lastname' | 'description'>;

export interface AdminUserOptionCategory {
  id: string;
  title: string;
  description: string | null;
}

export interface AdminUserOption {
  /** Clé de l'option en minuscules (ou_admin_theme) */
  id: string;
  label: string;
  help: string | null;
  value: string;
  choices: { value: string; label: string }[];
  category: AdminUserOptionCategory | null;
  permissions: { edit: boolean; disable: boolean; delete: boolean };
}
