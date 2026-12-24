/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Types et rôles des tokens d'API : clés de traduction du nom et de la description de chacun
 */
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import type { AdminApiTokenRole, AdminApiTokenScope } from '@/ts/Admin/Api/AdminApiToken.type';

export const API_TOKEN_SCOPES: { value: AdminApiTokenScope; label: string; help: string; description: string }[] = [
  {
    value: 'public',
    label: t('api_token.scopes.public'),
    help: t('api_token.scopes.public_help'),
    description: t('api_token.scopes.public_description'),
  },
  {
    value: 'back_office',
    label: t('api_token.scopes.back_office'),
    help: t('api_token.scopes.back_office_help'),
    description: t('api_token.scopes.back_office_description'),
  },
];

export const API_TOKEN_ROLES: { value: AdminApiTokenRole; label: string; help: string }[] = [
  { value: 'read', label: t('api_token.roles.read'), help: t('api_token.roles.read_help') },
  { value: 'write', label: t('api_token.roles.write'), help: t('api_token.roles.write_help') },
  { value: 'admin', label: t('api_token.roles.admin'), help: t('api_token.roles.admin_help') },
];

/**
 * Type lu dans l'adresse, null s'il est absent ou inconnu
 * @param value
 */
export function scopeOf(value: unknown): AdminApiTokenScope | null {
  return API_TOKEN_SCOPES.find((scope) => scope.value === value)?.value ?? null;
}
