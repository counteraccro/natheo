/**
 * @author Gourdon Aymeric
 * @version 1.4
 * Description d'un écran de liste, état calculé par useCollectionScreen() et affiché par le thème
 */
import type { Component, Ref, ShallowRef } from 'vue';
import type { LocationQuery } from 'vue-router';
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';
import type { DataTableAction, DataTableColumn } from '@/ts/Admin/Ui/Data/UiDataTable.type';
import type { AdminCollection } from '@/vue/Composables/Admin/useAdminCollection';
import type { ScreenComponent, ScreenItem } from '@/ts/Admin/Screen/Screen.type';
import type { AdminBootstrapUrls } from '@/ts/Admin/App/AdminBootstrap.type';

/** Rendu d'une colonne : texte, nombre, date relative, pastille colorée, auteur */
export type CollectionColumnType = 'text' | 'number' | 'date' | 'badge' | 'author';

export interface CollectionColumn {
  key: string;
  /** Clé de traduction */
  label: string;
  type?: CollectionColumnType;
  sortable?: boolean;
  /** Pastille : champ qui porte la couleur #rrggbb */
  color?: string;
  hidden?: boolean;
  hideBelow?: 'md' | 'lg';
  /** Composant du module, reçoit { row, value } */
  component?: ScreenComponent;
  /** Composant placé devant le libellé dans une liste en lignes (aperçu de l'élément) */
  lead?: boolean;
}

/** Liste de valeurs propre au module, paramètre de l'API */
export interface CollectionSelectFilter {
  type: 'select';
  param: string;
  /** Clés de traduction du nom du filtre et de la valeur qui n'en retient aucune */
  label: string;
  allLabel: string;
  options: { value: string; label: string }[];
}

/** Paramètre posé par l'adresse (lien, composant du module), sans champ dans le thème */
export interface CollectionQueryFilter {
  type: 'query';
  param: string;
}

/**
 * Filtres : statut (status), éléments de l'utilisateur (author=me) et filtres du module ; chacun est lu dans
 * l'adresse de la liste et écrit dedans
 */
export type CollectionFilter = 'status' | 'author' | CollectionSelectFilter | CollectionQueryFilter;

/** Modification propre au module, envoyée en PATCH à un élément modifiable */
interface PatchActionBase<T extends ScreenItem> {
  type: 'patch';
  /** Identifiant de l'action, unique dans la liste */
  id: string;
  /** Clé de traduction */
  label: string;
  icon: IconName;
  operation: string;
  /** Corps envoyé */
  payload?: Record<string, unknown>;
  /** Élément concerné par l'action, en plus du droit de modification (statut déjà atteint…) */
  eligible?: (row: T) => boolean;
}

/** Modification d'une ligne propre au module */
export interface CollectionRowPatchAction<T extends ScreenItem = ScreenItem> extends PatchActionBase<T> {
  /** Clé de traduction du titre de la confirmation, {label} ; sans elle l'action part aussitôt */
  confirm?: string;
  /** Clé de traduction de la notification après l'écriture, {label} */
  success: string;
  /** Autres éléments de la page modifiés par l'écriture (défaut retiré d'un autre élément…), annoncés avec elle */
  related?: (row: T, rows: T[]) => (string | number)[];
}

/** Lien d'une ligne vers une adresse hors de l'application (page Twig, usurpation…), ouverte dans l'onglet */
export interface CollectionRowLinkAction<T extends ScreenItem = ScreenItem> {
  type: 'link';
  /** Identifiant de l'action, unique dans la liste */
  id: string;
  /** Clé de traduction */
  label: string;
  icon: IconName;
  /** Adresse de la ligne, null quand le lien n'a pas lieu d'être ; urls = adresses du démarrage */
  href: (row: T, urls: Partial<AdminBootstrapUrls>) => string | null;
  /** Élément concerné par le lien (droit lu dans permissions…) */
  eligible?: (row: T) => boolean;
}

/** Envoi d'une ligne à une opération du module (POST), sans la modifier (envoi d'un email de test…) */
export interface CollectionRowPostAction<T extends ScreenItem = ScreenItem> {
  type: 'post';
  /** Identifiant de l'action, unique dans la liste */
  id: string;
  /** Clé de traduction */
  label: string;
  icon: IconName;
  operation: string;
  /** Chemin de la collection qui reçoit l'envoi */
  path: string;
  /** Corps envoyé ; iri = IRI de la ligne, locale = langue de l'interface */
  body: (row: T, context: { iri: string; locale: string }) => Record<string, unknown>;
  /** Clé de traduction de la notification après l'envoi, {label} */
  success: string;
}

export type CollectionRowAction<T extends ScreenItem = ScreenItem> =
  | { type: 'edit'; route: string; operation: string }
  /** Ouverture d'un élément en consultation seule, pour une ressource sans modification */
  | { type: 'view'; route: string; operation: string }
  | { type: 'toggle'; operation: string }
  | { type: 'delete'; operation: string }
  | CollectionRowPatchAction<T>
  | CollectionRowLinkAction<T>
  | CollectionRowPostAction<T>;

/** Modification groupée propre au module : un PATCH par élément modifiable, corps complété par celui du dialogue */
export interface CollectionPatchAction<T extends ScreenItem = ScreenItem> extends PatchActionBase<T> {
  /** Clé de traduction du titre de la confirmation, {count} ; sans confirmation ni dialogue l'action part aussitôt */
  confirm?: string;
  /**
   * Dialogue du module, reçoit { count, kept } et émet submit (corps ajouté au payload) ou cancel ;
   * il remplace la confirmation
   */
  dialog?: ScreenComponent;
}

export type CollectionBulkAction<T extends ScreenItem = ScreenItem> =
  { type: 'disable' | 'enable' | 'delete'; operation: string } | CollectionPatchAction<T>;

/**
 * Textes propres au module, clés de traduction (paramètre label) ; ceux d'une action sont exigés quand la liste
 * la déclare (defineCollectionScreen)
 */
export interface CollectionMessages {
  /** Désactivation d'un élément, {label} */
  confirmDisable?: string;
  /** Suppression d'un élément, {label} */
  confirmDelete?: string;
  /** Texte du dialogue de suppression, {label} ; « action définitive » sans lui */
  deleteDetail?: string;
  /** Bouton du dialogue de suppression ; « Supprimer » sans lui */
  deleteLabel?: string;
  /** Notification après désactivation, {label} */
  disabled?: string;
  /** Notification après activation, {label} */
  enabled?: string;
  /** Notification après suppression, {label} */
  deleted?: string;
  /** Valeur « me » du filtre d'auteur, « Mes éléments » sans elle */
  authorMe?: string;
}

export interface CollectionScreenDescriptor<T extends ScreenItem = ScreenItem> {
  /** Chemin de la collection (/admin/tags) */
  resource: string;
  title: string;
  description?: string;
  icon?: IconName;
  /** Opération de lecture de la liste : page introuvable sans elle */
  read: { operation: string };
  columns: CollectionColumn[];
  filters?: CollectionFilter[];
  /** Route de création et opération qui la permet */
  create?: { route: string; label: string; operation: string };
  actions?: CollectionRowAction<T>[];
  bulkActions?: CollectionBulkAction<T>[];
  /** Composant du module affiché au-dessus de la liste, reçoit { screen } */
  header?: ScreenComponent;
  /** Libellé d'un élément dans les confirmations et notifications */
  rowLabel: (row: T) => string;
  /** État qui empêche la suppression malgré le droit (tag utilisé…) */
  deletable?: (row: T) => boolean;
  /** État qui empêche la désactivation malgré le droit (menu par défaut…) */
  disableable?: (row: T) => boolean;
  messages: CollectionMessages;
}

/** Valeur d'un filtre et son libellé traduit */
export interface ScreenOption {
  value: string;
  label: string;
}

/** Filtre du module affiché par le thème, traduit, la première valeur pour tous */
export interface ScreenSelectFilter {
  param: string;
  label: string;
  options: ScreenOption[];
}

/** Dialogue d'une action groupée en attente de réponse, affiché par ScreenBulkDialog */
export interface BulkDialogRequest {
  component: Component;
  count: number;
  kept: number;
}

/** Résultat d'une action groupée */
export interface BulkResult {
  done: number;
  failed: number;
}

/** État et actions de l'écran, donnés au thème */
export interface CollectionScreenState<T extends ScreenItem = ScreenItem> {
  descriptor: CollectionScreenDescriptor<T>;
  collection: AdminCollection<T>;
  /** Colonnes traduites pour UiDataTable */
  columns: DataTableColumn[];
  /** Le bouton de création est montré */
  canCreate: boolean;
  /** Adresse de l'écran de création avec celle de la liste, vide sans création */
  readonly createHref: string;
  /** Terme saisi dans la recherche, gardé dans l'adresse */
  term: Ref<string>;
  /** Adresse de la liste, à reprendre dans les liens vers ses éléments */
  listQuery(): LocationQuery;
  /** Valeurs traduites du filtre de statut, la première pour tous */
  statusOptions: ScreenOption[];
  /** Valeurs traduites du filtre d'auteur, la première pour tous */
  authorOptions: ScreenOption[];
  /** Filtres du module avec leurs valeurs */
  selectFilters: ScreenSelectFilter[];
  /** Valeur d'une cellule en texte : login de l'auteur, date et heure, valeur brute sinon */
  cellText(column: CollectionColumn, row: T): string;
  /** La requête SQL est demandée et peut être enregistrée (super administrateur) */
  canSql: boolean;
  bulkActions: DataTableAction[];
  /** Actions visibles d'une ligne, selon ses droits */
  actionsFor(row: T): DataTableAction[];
  runAction(id: string, row: T): Promise<void>;
  runBulk(id: string, keys: (string | number)[]): Promise<BulkResult | null>;
  /** Dialogue ouvert par une action groupée, null sinon */
  bulkDialog: ShallowRef<BulkDialogRequest | null>;
  /** Réponse du dialogue : corps à envoyer, null pour annuler */
  answerBulkDialog(payload: Record<string, unknown> | null): void;
  /** Sélectionne toute la collection (plafonnée) */
  selectAll(): Promise<void>;
  /** Dernière requête enregistrée, une même requête n'est enregistrée qu'une fois */
  savedSql: Ref<string | null>;
  saveSql(sql: string): Promise<void>;
  /** Valeur de chaque filtre déclaré par son paramètre (status, author, moderation…), liée à la collection */
  filter: Record<string, Ref<string>>;
}
