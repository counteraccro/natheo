/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource AdminApiToken de l'API v2 (GET /admin/api_tokens)
 */

export type AdminApiTokenScope = 'public' | 'back_office';

export type AdminApiTokenRole = 'read' | 'write' | 'admin';

export interface AdminApiToken {
  id: number;
  name: string;
  comment: string | null;
  /** Fixé à la création */
  scope: AdminApiTokenScope;
  /** Rôle d'un token public, null pour un token du back-office */
  role: AdminApiTokenRole | null;
  /** Date AAAA-MM-JJ, null sans expiration */
  expiresAt: string | null;
  expired: boolean;
  disabled: boolean;
  lastUsedAt: string | null;
  createdAt: string | null;
  updatedAt: string | null;
  /** Valeur en clair, dans la réponse de la création seulement */
  token?: string | null;
  permissions: { edit: boolean; disable: boolean; delete: boolean };
}
