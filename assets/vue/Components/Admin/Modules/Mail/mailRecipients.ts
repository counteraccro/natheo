/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Libellé des destinataires d'un email
 */
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import type { AdminMailRecipients } from '@/ts/Admin/Api/AdminMail.type';

/**
 * Clé de traduction des destinataires
 * @param recipients
 */
export function recipientsLabel(recipients: AdminMailRecipients): string {
  return recipients === 'super_admins' ? t('mail.recipient.super_admins') : t('mail.recipient.user');
}
