/**
 * @author Gourdon Aymeric
 * @version 1.2
 * Éditeur d'une page : lecture de la page et de son brouillon, enregistrement dans la bonne ressource (page jamais
 * publiée, brouillon d'une page publiée), publication, validation, archivage, suppression et sauvegardes automatiques
 */
import {
  computed,
  inject,
  ref,
  shallowRef,
  watch,
  type ComputedRef,
  type InjectionKey,
  type Ref,
  type ShallowRef,
} from 'vue';
import type { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { toApiError, notifyApiError } from '@/vue/Composables/Global/Api/notifyApiError';
import { notify } from '@/vue/Composables/Global/toast';
import { leaveGuard } from '@/vue/Composables/Admin/leaveGuard';
import { useFormErrors, violationsFrom } from '@/vue/Composables/Admin/Ui/useFormErrors';
import { notifyResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import { PAGE_COLLECTION } from '@/vue/Composables/Admin/Page/pageSearch';
import { newPageForm, toPageForm, toPagePayload, type PageForm } from '@/vue/Composables/Admin/Page/pageContent';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { Translator } from '@/vue/Composables/Admin/useTranslate';
import type { FormErrors } from '@/ts/Admin/Ui/Form/UiForm.type';
import type { Paginated } from '@/ts/Global/Api/Hydra.type';
import type {
  AdminPageContent,
  AdminPageDraft,
  AdminPageItem,
  AdminPageRevision,
  AdminPageValidationDecision,
} from '@/ts/Admin/Api/AdminPage.type';

/** Brouillons */
export const PAGE_DRAFT_COLLECTION = '/admin/page_drafts';
/** Sauvegardes automatiques */
export const PAGE_REVISION_COLLECTION = '/admin/page_revisions';
/** Délai de la sauvegarde automatique après la dernière modification, en millisecondes */
export const AUTOSAVE_DELAY = 2000;
/** Clé du formulaire dans le suivi du départ */
export const PAGE_LEAVE_KEY = 'page';

/** État de la sauvegarde automatique */
export type AutosaveState = 'idle' | 'pending' | 'saved' | 'error';

export interface PageEditorDeps {
  api: ApiClient;
  t: Translator['t'];
  /** Préfixe de l'API, pour écrire les IRI */
  apiPrefix: string;
  locales: string[];
  openComment: boolean;
  commentWaitValidation: boolean;
  /** Une sauvegarde restaurée garde les menus de la page, quand l'utilisateur ne peut pas les changer */
  keepMenus?: boolean;
  /** Délai de la sauvegarde automatique, remplacé dans les tests */
  autosaveDelay?: number;
}

export interface PageEditor {
  /** Identifiant de la page, null avant sa création */
  id: Ref<number | null>;
  /** Page enregistrée, version en ligne pour une page publiée */
  page: Ref<AdminPageItem | null>;
  /** Brouillon enregistré d'une page publiée */
  draft: Ref<AdminPageDraft | null>;
  form: Ref<PageForm | null>;
  errors: FormErrors;
  loading: Ref<boolean>;
  /** Écriture en cours */
  busy: Ref<boolean>;
  /** La page ou son brouillon a changé depuis sa lecture */
  conflict: Ref<boolean>;
  /** Erreur de lecture (404, 403) */
  error: ShallowRef<ApiError | null>;
  /** Les modifications passent par le brouillon : la page est en ligne */
  usesDraft: ComputedRef<boolean>;
  /** Contenu non modifiable : page archivée, droits, validation en attente pour un contributeur */
  readOnly: ComputedRef<boolean>;
  dirty: ComputedRef<boolean>;
  /** Il y a quelque chose à publier : brouillon enregistré, page jamais publiée ou modifications en cours */
  publishable: ComputedRef<boolean>;
  autosave: Ref<AutosaveState>;
  autosavedAt: Ref<string | null>;
  /** Sauvegarde automatique des modifications en cours, envoyée ou restaurée, null une fois la page enregistrée ou relue */
  autosavedRevision: Ref<number | null>;
  /** Sauvegarde automatique plus récente que la version enregistrée, proposée à la restauration */
  newerRevision: Ref<AdminPageRevision | null>;
  load(id?: number | null): Promise<void>;
  /** Enregistre le formulaire ; renvoie true en cas de succès */
  save(): Promise<boolean>;
  publish(): Promise<boolean>;
  decide(decision: AdminPageValidationDecision, reason?: string): Promise<boolean>;
  discardDraft(): Promise<boolean>;
  /** Modifie l'état de la page (disabled, landingPage, status) */
  patchState(body: Record<string, unknown>): Promise<boolean>;
  remove(): Promise<boolean>;
  revisions(): Promise<AdminPageRevision[]>;
  /** Charge une sauvegarde dans le formulaire, sans l'enregistrer */
  restore(revisionId: number): Promise<boolean>;
  dismissRevision(): void;
  dispose(): void;
}

/**
 * Crée l'éditeur
 * @param deps
 */
export function createPageEditor(deps: PageEditorDeps): PageEditor {
  const { api, t, locales } = deps;
  const id = ref<number | null>(null);
  const page = ref<AdminPageItem | null>(null) as Ref<AdminPageItem | null>;
  const draft = ref<AdminPageDraft | null>(null) as Ref<AdminPageDraft | null>;
  const form = ref<PageForm | null>(null) as Ref<PageForm | null>;
  const errors = useFormErrors();
  const loading = ref(false);
  const busy = ref(false);
  const conflict = ref(false);
  const error = shallowRef<ApiError | null>(null);
  const autosave = ref<AutosaveState>('idle');
  const autosavedAt = ref<string | null>(null);
  const autosavedRevision = ref<number | null>(null);
  const newerRevision = ref<AdminPageRevision | null>(null) as Ref<AdminPageRevision | null>;
  let pageEtag: string | null = null;
  let draftEtag: string | null = null;
  let timer: ReturnType<typeof setTimeout> | null = null;
  let lastRevision = '';
  // Augmente à chaque changement de référence : la réponse d'une sauvegarde plus ancienne est ignorée
  let revisionRequest = 0;

  const iri = (collection: string, itemId: number): string => `${deps.apiPrefix}${collection}/${itemId}`;
  const payload = (): Record<string, unknown> => toPagePayload(form.value!, iri);

  const usesDraft = computed(() => page.value?.status === 'publish');
  const readOnly = computed(() => {
    const current = page.value;
    if (current === null) return false;
    return (
      current.status === 'archived' ||
      !current.permissions.edit ||
      (current.validationStatus === 'pending' && !current.can.validate)
    );
  });
  const dirty = computed(() => form.value !== null && leaveGuard.isDirty(PAGE_LEAVE_KEY));
  const publishable = computed(
    () => page.value !== null && (page.value.status === 'draft' || page.value.hasDraft || dirty.value)
  );

  const cancelRevision = (): void => {
    revisionRequest++;
    if (timer !== null) clearTimeout(timer);
    timer = null;
  };

  const track = (): void => {
    leaveGuard.track(PAGE_LEAVE_KEY, () => form.value);
    cancelRevision();
    lastRevision = JSON.stringify(form.value);
    autosave.value = 'idle';
    autosavedRevision.value = null;
  };

  /**
   * Erreur d'une écriture : conflit, erreurs des champs ou notification
   * @param caught
   */
  const fail = (caught: unknown): void => {
    const apiError = toApiError(caught);
    if (apiError.status === 412) {
      conflict.value = true;
      notify('warning', t('admin_app.resource.conflict_title'), t('admin_app.resource.conflict_text'));
    } else if (apiError.status === 422) {
      errors.set(violationsFrom(apiError.body));
    } else {
      notifyApiError(apiError);
    }
  };

  /**
   * Écriture : une à la fois, erreurs traitées par fail()
   * @param run
   */
  const write = async (run: () => Promise<void>): Promise<boolean> => {
    if (busy.value) return false;
    busy.value = true;
    try {
      await run();
      return true;
    } catch (caught) {
      fail(caught);
      return false;
    } finally {
      busy.value = false;
    }
  };

  const readPage = async (): Promise<void> => {
    const resource = await api.getResource<AdminPageItem>(`${PAGE_COLLECTION}/${id.value}`);
    page.value = resource.data;
    pageEtag = resource.etag;
  };

  /** Contenu chargé dans le formulaire : brouillon d'une page publiée, sinon la page */
  const readContent = async (): Promise<AdminPageContent> => {
    draft.value = null;
    draftEtag = null;
    if (page.value!.status === 'publish' && page.value!.hasDraft) {
      const resource = await api.getResource<AdminPageDraft>(`${PAGE_DRAFT_COLLECTION}/${id.value}`);
      draft.value = resource.data;
      draftEtag = resource.etag;
      return resource.data;
    }
    return page.value!;
  };

  const savedAt = (): string | null => draft.value?.updatedAt ?? page.value?.updatedAt ?? null;

  /** Sauvegarde automatique plus récente que la version enregistrée, quel que soit son auteur */
  const findNewerRevision = async (): Promise<void> => {
    newerRevision.value = null;
    if (readOnly.value) return;
    try {
      const [latest] = await revisions();
      const reference = savedAt();
      if (latest?.createdAt && (reference === null || latest.createdAt > reference)) {
        newerRevision.value = latest;
      }
    } catch {
      newerRevision.value = null;
    }
  };

  const changed = (): void => notifyResourceChange(PAGE_COLLECTION, { ids: id.value === null ? [] : [id.value] });

  const scheduleRevision = (): void => {
    if (timer !== null) clearTimeout(timer);
    timer = null;
    if (form.value === null || readOnly.value || busy.value || JSON.stringify(form.value) === lastRevision) return;
    autosave.value = 'pending';
    timer = setTimeout(() => void sendRevision(), deps.autosaveDelay ?? AUTOSAVE_DELAY);
  };

  const sendRevision = async (): Promise<void> => {
    timer = null;
    if (form.value === null || readOnly.value) return;
    const snapshot = JSON.stringify(form.value);
    const request = ++revisionRequest;
    try {
      const revision = await api.post<AdminPageRevision>(PAGE_REVISION_COLLECTION, {
        page: id.value === null ? null : iri(PAGE_COLLECTION, id.value),
        content: payload(),
      });
      if (request !== revisionRequest) return;
      lastRevision = snapshot;
      autosave.value = 'saved';
      autosavedAt.value = revision.createdAt;
      autosavedRevision.value = revision.id;
    } catch {
      if (request === revisionRequest) autosave.value = 'error';
    }
  };

  watch(form, scheduleRevision, { deep: true });

  const load = async (nextId: number | null = id.value): Promise<void> => {
    id.value = nextId;
    loading.value = true;
    error.value = null;
    conflict.value = false;
    errors.clearAll();
    autosave.value = 'idle';
    autosavedAt.value = null;
    try {
      if (id.value === null) {
        page.value = null;
        draft.value = null;
        pageEtag = null;
        form.value = newPageForm(deps);
      } else {
        await readPage();
        form.value = toPageForm(await readContent(), locales);
      }
      track();
      await findNewerRevision();
    } catch (caught) {
      error.value = toApiError(caught);
      form.value = null;
    } finally {
      loading.value = false;
    }
  };

  /** Recharge la page et le formulaire après une écriture */
  const reload = async (): Promise<void> => {
    await readPage();
    form.value = toPageForm(await readContent(), locales);
    track();
  };

  const saveForm = async (): Promise<void> => {
    errors.clearAll();
    if (id.value === null) {
      const created = await api.postResource<AdminPageItem>(PAGE_COLLECTION, payload());
      id.value = created.data.id;
      page.value = created.data;
      pageEtag = created.etag;
      form.value = toPageForm(created.data, locales);
    } else if (usesDraft.value) {
      const saved = await api.putResource<AdminPageDraft>(`${PAGE_DRAFT_COLLECTION}/${id.value}`, payload(), {
        ifMatch: draftEtag,
      });
      draft.value = saved.data;
      draftEtag = saved.etag;
      form.value = toPageForm(saved.data, locales);
      await readPage();
    } else {
      const saved = await api.patchResource<AdminPageItem>(`${PAGE_COLLECTION}/${id.value}`, payload(), {
        ifMatch: pageEtag,
      });
      page.value = saved.data;
      pageEtag = saved.etag;
      form.value = toPageForm(saved.data, locales);
    }
    conflict.value = false;
    newerRevision.value = null;
    track();
    changed();
  };

  /** Enregistre les modifications en cours avant une action qui les prend en compte */
  const saveIfNeeded = async (): Promise<void> => {
    if (form.value !== null && !readOnly.value && (dirty.value || id.value === null)) {
      await saveForm();
    }
  };

  const revisions = async (): Promise<AdminPageRevision[]> => {
    const query = id.value === null ? {} : { page: id.value };
    const result: Paginated<AdminPageRevision> = await api.getCollection<AdminPageRevision>(
      PAGE_REVISION_COLLECTION,
      query
    );
    return result.members;
  };

  return {
    id,
    page,
    draft,
    form,
    errors,
    loading,
    busy,
    conflict,
    error,
    usesDraft,
    readOnly,
    dirty,
    publishable,
    autosave,
    autosavedAt,
    autosavedRevision,
    newerRevision,
    load,
    save: () => write(saveForm),
    publish: () =>
      write(async () => {
        await saveIfNeeded();
        await api.post(`/admin/page_publications`, { page: iri(PAGE_COLLECTION, id.value!) });
        await reload();
        changed();
      }),
    decide: (decision, reason) =>
      write(async () => {
        if (decision === 'submit' || decision === 'approve') await saveIfNeeded();
        await api.post(`/admin/page_validations`, {
          page: iri(PAGE_COLLECTION, id.value!),
          decision,
          ...(reason ? { reason } : {}),
        });
        await reload();
        changed();
      }),
    discardDraft: () =>
      write(async () => {
        if (draftEtag !== null) {
          await api.delete(`${PAGE_DRAFT_COLLECTION}/${id.value}`, { ifMatch: draftEtag });
        }
        await reload();
        changed();
      }),
    patchState: (body) =>
      write(async () => {
        const saved = await api.patchResource<AdminPageItem>(`${PAGE_COLLECTION}/${id.value}`, body, {
          ifMatch: pageEtag,
        });
        page.value = saved.data;
        pageEtag = saved.etag;
        if (body.status === 'archived') await reload();
        changed();
      }),
    remove: () =>
      write(async () => {
        await api.delete(`${PAGE_COLLECTION}/${id.value}`, { ifMatch: pageEtag });
        leaveGuard.untrack(PAGE_LEAVE_KEY);
        notifyResourceChange(PAGE_COLLECTION, { ids: [id.value!], deleted: true });
      }),
    revisions,
    restore: (revisionId) =>
      write(async () => {
        const revision = await api.get<AdminPageRevision>(`${PAGE_REVISION_COLLECTION}/${revisionId}`);
        const menus = form.value?.menus;
        cancelRevision();
        form.value = toPageForm(deps.keepMenus && menus ? { ...revision, menus } : revision, locales);
        lastRevision = JSON.stringify(form.value);
        autosave.value = 'idle';
        autosavedRevision.value = revisionId;
        newerRevision.value = null;
        errors.clearAll();
      }),
    dismissRevision: () => {
      newerRevision.value = null;
    },
    dispose: () => {
      if (timer !== null) clearTimeout(timer);
      leaveGuard.untrack(PAGE_LEAVE_KEY);
    },
  };
}

/** Éditeur et langue affichée, partagés par les parties de l'écran */
export interface PageEditorContext {
  editor: PageEditor;
  /** Langue des champs traduits, commune aux onglets */
  locale: Ref<string>;
  /** Position de la langue dans les traductions du formulaire */
  localeIndex: ComputedRef<number>;
  /** Onglet ouvert */
  tab: Ref<string>;
  /** Emplacement du bloc ouvert dans l'onglet Contenu */
  slot: Ref<number>;
}

export const PAGE_EDITOR: InjectionKey<PageEditorContext> = Symbol('natheo.admin.page_editor');

/**
 * Éditeur fourni par l'écran d'édition (usePageEditorScreen)
 */
export function usePageEditor(): PageEditorContext {
  const context = inject(PAGE_EDITOR, null);
  if (context === null) throw new Error("usePageEditor() hors de l'écran d'édition d'une page");
  return context;
}
