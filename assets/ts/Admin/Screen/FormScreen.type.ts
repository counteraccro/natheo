/**
 * @author Gourdon Aymeric
 * @version 1.9
 * Description d'un écran de formulaire, état calculé par useFormScreen() et affiché par le thème
 */
import type { Component, Ref, ShallowRef } from 'vue';
import type { LocationQuery } from 'vue-router';
import type { AdminResource } from '@/vue/Composables/Admin/useAdminResource';
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';
import type { ScreenComponent, ScreenItem } from '@/ts/Admin/Screen/Screen.type';
import type { SectionKind } from '@/vue/Composables/Admin/Screen/sectionKinds';
import type { ResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import type { AdminEditorKeyword, AdminEditorPreset } from '@/ts/Admin/Editor/AdminEditor.type';

interface BaseField {
  /** Propriété de la ressource, chemin des erreurs de l'API */
  name: string;
  /** Clé de traduction */
  label?: string;
  help?: string;
  /** Champ affiché selon les valeurs du formulaire, non envoyé quand il est masqué */
  visibleWhen?: (data: Record<string, unknown>) => boolean;
}

/** Réglages de l'éditeur de texte d'un champ */
interface TextEditorOptions {
  preset?: AdminEditorPreset;
  /** Hauteur minimale en lignes */
  rows?: number;
  /** Clé de traduction du texte d'aide affiché dans la zone vide */
  placeholder?: string;
  /** Mots-clés insérables, lus dans l'élément (e-mails) */
  keywords?: (data: Record<string, unknown>) => AdminEditorKeyword[];
}

export type FormField =
  | (BaseField & { type: 'text' | 'textarea'; maxlength?: number })
  | (BaseField & { type: 'switch' })
  | (BaseField & { type: 'select'; options: { value: string; label: string }[] })
  | (BaseField & { type: 'color'; suggestions?: number })
  /** Date AAAA-MM-JJ, envoyée vide quand le champ est vidé ; min au même format */
  | (BaseField & { type: 'date'; min?: () => string })
  /** Texte mis en forme, enregistré en Markdown */
  | (BaseField & TextEditorOptions & { type: 'textEditor' })
  /** Un champ par langue du site dans la liste translations ({ locale, <field> }), éditeur de texte avec textEditor */
  | (BaseField &
      TextEditorOptions & {
        type: 'translations';
        field: string;
        input?: 'text' | 'textEditor';
        maxlength?: number;
        copyFromCurrent?: boolean;
      })
  /**
   * Composant du module, reçoit { data, screen } et placement dans une section wide ; avec submit, il reçoit aussi
   * en v-model les propriétés de names (name sans elles), envoyées à l'API, et affiche leurs erreurs
   */
  | (BaseField & {
      type: 'component';
      component: ScreenComponent;
      submit?: boolean;
      names?: string[];
      /** Valeurs envoyées pour names quand elles diffèrent des données lues (objets lus, IRI envoyées) */
      serialize?: (
        data: Record<string, unknown>,
        iri: (collection: string, id: number | string) => string
      ) => Record<string, unknown>;
    });

/** Champ composant du module */
export type ComponentField = Extract<FormField, { type: 'component' }>;

/** Place d'une section wide : toute la largeur de l'écran (page) ou volet de l'élément (pane) */
export type FormPlacement = 'page' | 'pane';

/** Champ d'une ligne par langue */
export type TranslationsField = Extract<FormField, { type: 'translations' }>;

export interface FormSection {
  /** Clés de traduction du titre et du sous-titre */
  title: string;
  description?: string;
  /** Type de la section, qui fixe son icône (SECTION_ICONS) */
  kind?: SectionKind;
  /** Section affichée seulement à la création (create) ou sur un élément enregistré (edit), toujours sans */
  on?: 'create' | 'edit';
  /** Section large, après les autres : le thème la place selon sa mise en page et donne placement à ses composants */
  wide?: boolean;
  fields: FormField[];
}

interface FormActionBase {
  /** Identifiant de l'action, unique dans le formulaire */
  id: string;
  /** Clé de traduction */
  label: string;
  icon: IconName;
  /** Opération appelée : action masquée sans elle */
  operation: string;
}

/** Ce que reçoit le corps d'une action */
export interface FormActionContext {
  /** IRI d'un élément (/api/v2/admin/mails/3) */
  iri: (collection: string, id: number | string) => string;
  /** Langue ouverte dans les onglets */
  locale: string;
}

/** Envoi des données du formulaire, enregistrées ou non, à une opération du module (POST) */
export interface FormPostAction<T extends ScreenItem = ScreenItem> extends FormActionBase {
  type: 'post';
  /** Chemin de la collection qui reçoit l'envoi */
  path: string;
  body: (data: T, context: FormActionContext) => Record<string, unknown>;
  /** Clé de traduction de la notification après l'envoi, {label} */
  success: string;
}

/** Dialogue du module, reçoit { screen } et émet close */
export interface FormDialogAction extends FormActionBase {
  type: 'dialog';
  component: ScreenComponent;
}

/** Action d'un élément enregistré, à côté du bouton d'enregistrement */
export type FormAction<T extends ScreenItem = ScreenItem> = FormPostAction<T> | FormDialogAction;

/** Action affichée par le thème */
export interface FormActionButton {
  id: string;
  label: string;
  icon: IconName;
}

/** Information propre au module, lue dans l'élément */
export interface FormMetaField<T extends ScreenItem = ScreenItem> {
  name: string;
  /** Clé de traduction */
  label: string;
  /** Valeur affichée, « — » quand elle est vide */
  value: (item: T) => string | null;
  /** Lien de la valeur */
  href?: (item: T) => string | null;
  /** Valeur en date ISO 8601, affichée en date relative */
  date?: boolean;
  /** Valeur donnée en clé de traduction */
  translate?: boolean;
  /** Clé de traduction affichée à la place d'une valeur vide (« — » par défaut) */
  empty?: string;
}

/** Informations affichées à côté du formulaire : communes par leur nom, propres au module par leur description */
export type FormMeta<T extends ScreenItem = ScreenItem> =
  'createdAt' | 'updatedAt' | 'author' | 'pageCount' | FormMetaField<T>;

export interface FormScreenDescriptor<T extends ScreenItem = ScreenItem> {
  /** Chemin de la collection (/admin/tags) */
  resource: string;
  /** Clés de traduction, {id} et {label} dans celles de l'édition et de la consultation (élément non modifiable) */
  title: { create: string; edit: string; view: string };
  /** Clés de traduction du texte sous le titre, aucun texte en consultation sans view */
  description?: { create: string; edit: string; view?: string };
  icon?: IconName;
  /** Route de la liste */
  back: string;
  /** Route d'édition, ouverte après une création (exigée avec create) */
  editRoute?: string;
  leaveKey: string;
  /** Données d'une création, d'après la requête de l'adresse */
  initial: (query: LocationQuery) => Partial<T>;
  sections: FormSection[];
  meta?: FormMeta<T>[];
  /** Opération de lecture : page d'édition introuvable sans elle */
  read: { operation: string };
  /** Opération de création, exigée par une route de création : page introuvable sans elle */
  create?: { operation: string };
  /** Opération de modification, pour savoir si l'élément est modifiable ; sans elle, consultation seule */
  update?: { operation: string };
  delete?: { operation: string };
  /**
   * Clés de traduction des notifications et de la suppression, {label} ; saved avec update, created avec create,
   * les autres avec delete
   */
  messages: {
    saved?: string;
    created?: string;
    confirmDelete?: string;
    /** Texte du dialogue de suppression ; « action définitive » sans lui */
    deleteDetail?: string;
    /** Bouton du dialogue de suppression ; « Supprimer » sans lui */
    deleteLabel?: string;
    deleted?: string;
  };
  rowLabel: (item: T) => string;
  /** Actions d'un élément enregistré, à côté de l'enregistrement */
  actions?: FormAction<T>[];
  /** Appelé avec l'élément créé, avant l'ouverture de sa page d'édition (valeur rendue une seule fois…) */
  afterCreate?: (item: T) => void | Promise<void>;
}

export interface FormScreenState<T extends ScreenItem = ScreenItem> {
  descriptor: FormScreenDescriptor<T>;
  resource: AdminResource<T>;
  /** IRI d'un élément de l'API (/api/v2/admin/mails/3) */
  iri(collection: string, id: number | string): string;
  /** Création pas encore enregistrée */
  isNew: Ref<boolean>;
  title: Ref<string>;
  /** Texte sous le titre, vide sans description */
  description: Ref<string>;
  /** Sections ordinaires affichées, selon leur option on */
  sections: Ref<FormSection[]>;
  /** Sections wide affichées, après les ordinaires */
  wideSections: Ref<FormSection[]>;
  locales: string[];
  /** Langue de l'interface, recopiée vers les autres quand la recopie est cochée */
  currentLocale: string;
  /** Langue ouverte dans les onglets des champs par langue, la même pour toutes les sections */
  activeLocale: Ref<string>;
  /** Modifications non enregistrées */
  dirty: Ref<boolean>;
  canDelete: Ref<boolean>;
  /** Libellé des boutons de suppression */
  deleteLabel: Ref<string>;
  canEdit: Ref<boolean>;
  /** Valeur d'un champ translations dans une langue */
  translation(field: TranslationsField, locale: string): string;
  setTranslation(field: TranslationsField, locale: string, value: string): void;
  /** Recopie de la langue de l'interface vers les autres langues des champs copyFromCurrent, cochée à la création */
  copying: Ref<boolean>;
  /** Coche ou décoche la recopie ; cochée, elle recopie aussitôt la langue de l'interface */
  setCopying(value: boolean): void;
  /** Champ d'une langue rempli par la recopie, non modifiable */
  isCopied(field: TranslationsField, locale: string): boolean;
  /** Chemin d'erreur du champ d'une langue (translations[1].label) */
  translationPath(field: TranslationsField, locale: string): string;
  /** Actions du module permises sur l'élément enregistré */
  actions: Ref<FormActionButton[]>;
  /** Action en cours */
  running: Ref<string | null>;
  runAction(id: string): Promise<void>;
  /** Dialogue ouvert par une action, à afficher avec { screen } */
  dialog: ShallowRef<Component | null>;
  closeDialog(): void;
  save(): Promise<void>;
  remove(): Promise<void>;
  reload(): Promise<void>;
  /**
   * Écriture faite ailleurs : recharge l'élément, signale le conflit s'il est modifié,
   * revient à la liste s'il est supprimé
   */
  externalChange(change: ResourceChange): Promise<void>;
  back(): void;
}
