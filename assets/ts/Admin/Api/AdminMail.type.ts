/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource AdminMail de l'API v2 (GET /admin/mails)
 */

export type AdminMailRecipients = 'user' | 'super_admins';

export interface AdminMailKeyWord {
  /** user.login, écrit [[user.login]] dans le texte */
  key: string;
  label: string;
}

export interface AdminMailTranslation {
  locale: string;
  /** Objet de l'email */
  title: string;
  /** Texte en Markdown */
  content: string;
}

export interface AdminMail {
  id: number;
  key: string;
  /** Nom de l'email dans la langue de l'interface */
  title: string;
  description: string;
  recipients: AdminMailRecipients;
  /** Lecture d'un élément seulement */
  keyWords: AdminMailKeyWord[];
  translations: AdminMailTranslation[];
  /** Un email avec le lien de choix du mot de passe se modifie par un super administrateur */
  permissions: { edit: boolean; disable: boolean; delete: boolean };
  updatedAt: string | null;
}

/** Email rendu par POST /admin/mail_previews */
export interface AdminMailPreview {
  subject: string;
  html: string;
}
