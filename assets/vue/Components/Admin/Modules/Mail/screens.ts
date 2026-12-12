/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écrans du module Emails : liste et formulaire, envoi de test et aperçu
 */
import {
  defineCollectionScreen,
  defineFormScreen,
  translationKey as t,
} from '@/vue/Composables/Admin/Screen/defineScreen';
import { recipientsLabel } from '@admin/Modules/Mail/mailRecipients';
import type { AdminMail } from '@/ts/Admin/Api/AdminMail.type';
import type { FormActionContext } from '@/ts/Admin/Screen/FormScreen.type';

const RESOURCE = '/admin/mails';
const TEST_OPERATION = 'admin_mail_test_post';

/**
 * Corps de l'envoi de test et de l'aperçu : texte de la langue ouverte, enregistré ou non
 * @param mail
 * @param context
 */
export function mailTestBody(mail: AdminMail, context: FormActionContext): Record<string, unknown> {
  const translation = mail.translations.find((candidate) => candidate.locale === context.locale);
  return {
    mail: context.iri(RESOURCE, mail.id),
    locale: context.locale,
    title: translation?.title ?? null,
    content: translation?.content ?? null,
  };
}

export const mailCollection = defineCollectionScreen<AdminMail>({
  resource: RESOURCE,
  title: t('mail.collection.title'),
  description: t('mail.collection.description'),
  icon: 'mail',
  read: { operation: 'admin_mail_get_collection' },
  columns: [
    {
      key: 'title',
      label: t('mail.collection.column_title'),
      sortable: true,
      component: () => import('@admin/Modules/Mail/MailTitleCell.vue'),
    },
    {
      key: 'recipients',
      label: t('mail.collection.column_recipients'),
      hideBelow: 'md',
      component: () => import('@admin/Modules/Mail/MailRecipientsBadge.vue'),
    },
    { key: 'updatedAt', label: t('mail.collection.column_updated_at'), sortable: true, type: 'date', hideBelow: 'lg' },
  ],
  actions: [
    { type: 'edit', route: 'mail_edit', operation: 'admin_mail_patch' },
    {
      type: 'post',
      id: 'test',
      label: t('mail.collection.action_test'),
      icon: 'send',
      operation: TEST_OPERATION,
      path: '/admin/mail_tests',
      body: (_, context) => ({ mail: context.iri, locale: context.locale }),
      success: t('mail.notify.test_sent'),
    },
  ],
  rowLabel: (mail) => mail.title,
  messages: {},
});

export const mailForm = defineFormScreen<AdminMail>({
  resource: RESOURCE,
  title: { create: t('mail.editor.title'), edit: t('mail.editor.title'), view: t('mail.editor.title') },
  description: { create: t('mail.editor.description'), edit: t('mail.editor.description') },
  icon: 'mail',
  back: 'mail_index',
  leaveKey: 'mail',
  initial: () => ({ translations: [], keyWords: [] }),
  sections: [
    {
      title: t('mail.editor.section_text'),
      description: t('mail.editor.section_text_description'),
      kind: 'content',
      fields: [
        { type: 'translations', name: 'translations', field: 'title', label: t('mail.editor.subject'), maxlength: 255 },
        {
          type: 'translations',
          name: 'translations',
          field: 'content',
          label: t('mail.editor.content'),
          help: t('mail.editor.content_help'),
          input: 'textEditor',
          preset: 'basic',
          rows: 10,
          keywords: (data) =>
            ((data as Partial<AdminMail>).keyWords ?? []).map((keyword) => ({
              keyword: `[[${keyword.key}]]`,
              label: keyword.label,
            })),
        },
      ],
    },
  ],
  meta: [
    {
      name: 'recipients',
      label: t('mail.editor.recipients'),
      value: (mail) => recipientsLabel(mail.recipients),
      translate: true,
    },
    'updatedAt',
  ],
  actions: [
    {
      type: 'dialog',
      id: 'preview',
      label: t('mail.editor.action_preview'),
      icon: 'eye',
      operation: 'admin_mail_preview_post',
      component: () => import('@admin/Modules/Mail/MailPreviewDialog.vue'),
    },
    {
      type: 'post',
      id: 'test',
      label: t('mail.editor.action_test'),
      icon: 'send',
      operation: TEST_OPERATION,
      path: '/admin/mail_tests',
      body: mailTestBody,
      success: t('mail.notify.test_sent'),
    },
  ],
  read: { operation: 'admin_mail_get' },
  update: { operation: 'admin_mail_patch' },
  messages: { saved: t('mail.notify.saved') },
  rowLabel: (mail) => mail.title,
});
