/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressources AdminNotification et AdminNotificationReading de l'API v2 (/admin/notifications,
 * /admin/notification_readings)
 */

/** Slugs de NotificationLevel */
export type AdminNotificationLevel = 'info' | 'warning' | 'alert';

/** Slugs de NotificationCategory */
export type AdminNotificationCategory = 'comment' | 'page' | 'sql' | 'admin';

/** Élément d'un module (commentaire, page) ou adresse d'un fichier */
export interface AdminNotificationLink {
  module: string | null;
  id: number | null;
  href: string | null;
}

export interface AdminNotification {
  id: number;
  level: AdminNotificationLevel;
  category: AdminNotificationCategory;
  /** Titre et texte traduits dans la langue de l'interface, texte simple */
  title: string;
  text: string;
  link: AdminNotificationLink | null;
  read: boolean;
  createdAt: string | null;
}

export interface AdminNotificationReading {
  /** Notifications passées en lues */
  updated: number;
}
