/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource AdminUser de l'API v2 (GET /admin/users)
 */

export type AdminUserRole = 'user' | 'contributor' | 'admin' | 'super_admin';

export interface AdminUser {
  id: number;
  /** null pour un compte anonymisé */
  email: string | null;
  login: string;
  firstname: string | null;
  lastname: string | null;
  role: AdminUserRole;
  disabled: boolean;
  founder: boolean;
  anonymous: boolean;
  avatar: string | null;
  lastLoginAt: string | null;
  createdAt: string | null;
  updatedAt: string | null;
  permissions: {
    edit: boolean;
    disable: boolean;
    delete: boolean;
    impersonate: boolean;
    resetPassword: boolean;
  };
}
