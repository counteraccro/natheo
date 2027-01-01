/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Édition d'une page depuis le site public
 */
import type { ComputedRef, Ref, ShallowRef, WritableComputedRef } from 'vue';
import type { EditorContext } from '@/vue/Composables/Admin/useAdminContext';
import type { Translator } from '@/vue/Composables/Admin/useTranslate';
import type { PageEditor } from '@/vue/Composables/Admin/Page/usePageEditor';
import type { AdminPageBlock } from '@/ts/Admin/Api/AdminPage.type';
import type { NotificationItem } from '@/ts/Toast/Toast.type';
import type { FrontPreview } from '@/ts/Front/FrontProps.type';

/** Aperçu servi par GET /admin/page_previews/{id} */
export interface AdminPagePreview extends FrontPreview {
  id: number;
}

export interface PageEditing {
  /** Formulaire, enregistrement, publication, validation, abandon, conflit et sauvegarde automatique */
  editor: PageEditor;
  /** Page, libellés et droits chargés */
  ready: Ref<boolean>;
  /** Échec du chargement des libellés ou des droits ; celui de la page est dans editor.error */
  error: ShallowRef<unknown>;
  t: Translator['t'];
  /** Langue modifiée et montrée par l'aperçu */
  locale: Ref<string>;
  locales: string[];
  defaultLocale: string;
  /** Titre dans la langue modifiée */
  title: WritableComputedRef<string>;
  /** Adresse de l'image d'en-tête, chaîne vide sans image */
  headerImage: WritableComputedRef<string>;
  /** Bloc du formulaire à un emplacement */
  blockAt(slot: number): AdminPageBlock | undefined;
  /** Markdown d'un bloc de texte dans la langue modifiée, chaîne vide pour un autre bloc */
  textAt(slot: number): string;
  setTextAt(slot: number, text: string): void;
  /** Aperçu en cours de lecture */
  refreshing: Ref<boolean>;
  /** Échec de la dernière lecture de l'aperçu, la page montre alors la version précédente */
  previewError: ShallowRef<unknown>;
  refreshPreview(): Promise<void>;
  /** Messages des enregistrements et des erreurs, à montrer par le thème */
  notifications: ComputedRef<NotificationItem[]>;
  dismiss(id: number): void;
  /** Adresse de la page sans le mode édition */
  leaveUrl: string;
  /** Contexte de l'éditeur de texte, fourni par SiteTextEditor */
  context: EditorContext;
}
