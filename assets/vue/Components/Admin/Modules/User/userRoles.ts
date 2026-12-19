/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Rôles du back-office : clés de traduction du nom et de la description de chaque rôle
 */
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import type { AdminUserRole } from '@/ts/Admin/Api/AdminUser.type';

export const USER_ROLES: { value: AdminUserRole; label: string; help: string }[] = [
  { value: 'user', label: t('user.role.user'), help: t('user.role.user_help') },
  { value: 'contributor', label: t('user.role.contributor'), help: t('user.role.contributor_help') },
  { value: 'admin', label: t('user.role.admin'), help: t('user.role.admin_help') },
  { value: 'super_admin', label: t('user.role.super_admin'), help: t('user.role.super_admin_help') },
];

/**
 * Clé de traduction du nom d'un rôle
 * @param role
 */
export function userRoleLabel(role: string): string {
  return USER_ROLES.find((candidate) => candidate.value === role)?.label ?? t('user.role.user');
}
