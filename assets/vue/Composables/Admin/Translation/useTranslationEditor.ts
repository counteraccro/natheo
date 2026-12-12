/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Édition des traductions d'un domaine, langue lue dans ?language= : les valeurs saisies restent en attente, toutes
 * pages et filtres confondus, jusqu'à leur enregistrement en un lot (If-Match) ; un enregistrement d'un autre compte
 * pendant la saisie est signalé, la saisie gardée ou abandonnée au choix
 */
import { computed, onBeforeUnmount, onMounted, ref, shallowRef, watch, type ComputedRef, type Ref } from 'vue';
import { onBeforeRouteUpdate, useRoute, useRouter } from 'vue-router';
import { notify } from '@/vue/Composables/Global/toast';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { leaveGuard } from '@/vue/Composables/Admin/leaveGuard';
import { useConfirm } from '@/vue/Composables/Admin/useConfirm';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useFormErrors, violationsFrom } from '@/vue/Composables/Admin/Ui/useFormErrors';
import { notifyResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import { TRANSLATION_SETS } from '@/vue/Composables/Admin/Translation/useTranslationDomains';
import type {
  AdminTranslationDomain,
  AdminTranslationLocaleStatistic,
  AdminTranslationMessage,
  AdminTranslationMessageState,
  AdminTranslationSet,
} from '@/ts/Admin/Api/AdminTranslation.type';
import type { FormErrors } from '@/ts/Admin/Ui/Form/UiForm.type';

/** Clé de la protection de sortie */
export const TRANSLATION_LEAVE_KEY = 'translation_edit';
/** Paramètre d'adresse de la langue ouverte */
export const LANGUAGE_QUERY = 'language';
/** Délai de la recherche après la dernière frappe */
const SEARCH_DELAY = 250;

export type TranslationMessageFilter = 'all' | AdminTranslationMessageState;

/** Valeur saisie d'une clé et valeur servie quand la saisie a commencé */
export interface TranslationDraft {
  value: string;
  original: string;
}

export interface TranslationEditor {
  domain: ComputedRef<string>;
  locale: ComputedRef<string>;
  /** Compteurs de chaque langue, pour les onglets */
  locales: ComputedRef<AdminTranslationLocaleStatistic[]>;
  set: Ref<AdminTranslationSet | null>;
  messages: Ref<AdminTranslationMessage[]>;
  total: Ref<number>;
  loading: Ref<boolean>;
  search: Ref<string>;
  filter: Ref<TranslationMessageFilter>;
  page: Ref<number>;
  itemsPerPage: Ref<number>;
  draft: Ref<Record<string, TranslationDraft>>;
  /** Clés modifiées et non enregistrées */
  changed: ComputedRef<string[]>;
  errors: FormErrors;
  /** Un autre compte a enregistré ce domaine dans cette langue pendant la saisie */
  conflict: Ref<boolean>;
  saving: Ref<boolean>;
  /** Valeur affichée dans le champ : saisie, sinon valeur servie */
  valueOf(message: AdminTranslationMessage): string;
  isPending(message: AdminTranslationMessage): boolean;
  /** Valeur enregistrée par un autre compte pendant la saisie de la clé, null sinon */
  theirs(message: AdminTranslationMessage): string | null;
  update(message: AdminTranslationMessage, value: string): void;
  undo(key: string): void;
  reset(): void;
  save(): Promise<void>;
  revert(message: AdminTranslationMessage): Promise<void>;
  openLocale(locale: string): void;
  keepMine(): void;
  dropMine(): void;
}

/** Valeur servie d'un message, vide tant qu'il n'est pas traduit */
export const servedValue = (message: AdminTranslationMessage): string => message.value ?? '';

/**
 * Clé visée par le chemin d'une violation (messages[2].value), selon l'ordre des clés envoyées
 * @param path
 * @param keys clés envoyées
 */
export function keyOfViolation(path: string, keys: string[]): string {
  const index = /^messages\[(\d+)]/.exec(path)?.[1];
  return index === undefined ? '' : (keys[Number(index)] ?? '');
}

export function useTranslationEditor(): TranslationEditor {
  const { api, t, translator, bootstrap, leave } = useAdminContext();
  const { confirm } = useConfirm();
  const route = useRoute();
  const router = useRouter();

  const domainStatistics = shallowRef<AdminTranslationDomain | null>(null);
  const set = ref<AdminTranslationSet | null>(null);
  const etag = ref<string | null>(null);
  const messages = ref<AdminTranslationMessage[]>([]);
  const total = ref(0);
  const loading = ref(true);
  const search = ref('');
  const filter = ref<TranslationMessageFilter>('all');
  const page = ref(1);
  const itemsPerPage = ref(bootstrap.options.itemsPerPage);
  const draft = ref<Record<string, TranslationDraft>>({});
  const errors = useFormErrors();
  const conflict = ref(false);
  const saving = ref(false);

  const domain = computed(() => String(route.params.domain ?? ''));
  const locales = computed(() => domainStatistics.value?.locales ?? []);
  const locale = computed(() => {
    const asked = route.query[LANGUAGE_QUERY];
    if (typeof asked === 'string' && bootstrap.locales.includes(asked)) return asked;
    return locales.value.find((statistic) => statistic.untranslated > 0)?.locale ?? bootstrap.locales[0] ?? '';
  });
  const changed = computed(() =>
    Object.entries(draft.value)
      .filter(([, entry]) => entry.value !== entry.original)
      .map(([key]) => key)
  );

  const setPath = (): string =>
    `/admin/translation_sets/${encodeURIComponent(domain.value)}/${encodeURIComponent(locale.value)}`;
  const failure = (caught: unknown): ApiError => (caught instanceof ApiError ? caught : ApiError.fromNetwork(caught));
  const report = (caught: unknown): void => {
    const error = failure(caught);
    notify('danger', error.title, error.detail ?? undefined);
  };

  let messagesRequest: AbortController | null = null;
  const loadMessages = async (): Promise<void> => {
    messagesRequest?.abort();
    const request = new AbortController();
    messagesRequest = request;
    try {
      const result = await api.getCollection<AdminTranslationMessage>(
        `${setPath()}/messages`,
        {
          search: search.value.trim() || undefined,
          state: filter.value === 'all' ? undefined : filter.value,
          page: page.value,
          itemsPerPage: itemsPerPage.value,
        },
        { signal: request.signal }
      );
      messages.value = result.members;
      total.value = result.total;
    } catch (caught) {
      if (!request.signal.aborted) report(caught);
    }
  };

  const loadSet = async (): Promise<void> => {
    const [statistics, resource] = await Promise.all([
      api.get<AdminTranslationDomain>(`/admin/translation_domains/${encodeURIComponent(domain.value)}`),
      api.getResource<AdminTranslationSet>(setPath()),
    ]);
    domainStatistics.value = statistics;
    set.value = resource.data;
    etag.value = resource.etag;
  };

  /** Relit le lot et la page affichée, la saisie en cours gardée */
  const refresh = async (): Promise<void> => {
    await loadSet();
    await loadMessages();
  };

  /** Ouvre le domaine et la langue de l'adresse, sans saisie */
  const open = async (): Promise<void> => {
    loading.value = true;
    draft.value = {};
    errors.clearAll();
    conflict.value = false;
    search.value = '';
    filter.value = 'all';
    page.value = 1;
    try {
      // La langue par défaut dépend des compteurs du domaine
      domainStatistics.value = await api.get<AdminTranslationDomain>(
        `/admin/translation_domains/${encodeURIComponent(domain.value)}`
      );
      await refresh();
    } catch (caught) {
      report(caught);
    } finally {
      loading.value = false;
    }
  };

  /** Annonce l'écriture aux écrans ouverts et met à jour les textes de l'interface quand ils sont dans cette langue */
  const announce = (): void => {
    notifyResourceChange(TRANSLATION_SETS, { ids: [`${domain.value}/${locale.value}`] });
    if (locale.value === translator.locale) void translator.reloadDomain(domain.value);
  };

  const save = async (): Promise<void> => {
    const keys = changed.value;
    if (saving.value || keys.length === 0) return;
    saving.value = true;
    errors.clearAll();
    try {
      await api.patch<AdminTranslationSet>(
        setPath(),
        { messages: keys.map((key) => ({ key, value: draft.value[key].value })) },
        { ifMatch: etag.value }
      );
      draft.value = {};
      conflict.value = false;
      await refresh();
      announce();
      notify('success', t('translation.edit.saved', { count: keys.length }));
    } catch (caught) {
      const error = failure(caught);
      if (error.status === 412) {
        conflict.value = true;
        await refresh();
      } else if (error.status === 422) {
        errors.set(
          violationsFrom(error.body).map((violation) => ({
            ...violation,
            propertyPath: keyOfViolation(violation.propertyPath, keys),
          }))
        );
      } else {
        report(error);
      }
    } finally {
      saving.value = false;
    }
  };

  const revert = async (message: AdminTranslationMessage): Promise<void> => {
    const confirmed = await confirm(
      message.orphan
        ? {
            title: t('translation.orphan.confirm_title'),
            message: t('translation.orphan.confirm_message', { key: message.key }),
            tone: 'danger',
            icon: 'trash',
            confirmLabel: t('translation.orphan.confirm'),
            confirmIcon: 'trash',
          }
        : {
            title: t('translation.revert.confirm_title'),
            message: t('translation.revert.confirm_message', {
              key: message.key,
              source: message.sourceValue ?? t('translation.message.untranslated_source'),
            }),
            icon: 'undo',
            confirmLabel: t('translation.revert.confirm'),
            confirmIcon: 'undo',
          }
    );
    if (!confirmed) return;
    try {
      await api.delete(`${setPath()}/overrides/${encodeURIComponent(message.key)}`);
      const { [message.key]: _removed, ...rest } = draft.value;
      draft.value = rest;
      errors.clear(message.key);
      await refresh();
      announce();
      notify('success', message.orphan ? t('translation.orphan.deleted') : t('translation.revert.done'));
    } catch (caught) {
      report(caught);
    }
  };

  let searchTimer: ReturnType<typeof setTimeout> | undefined;
  watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      if (page.value === 1) void loadMessages();
      else page.value = 1;
    }, SEARCH_DELAY);
  });
  watch(filter, () => {
    if (page.value === 1) void loadMessages();
    else page.value = 1;
  });
  watch([page, itemsPerPage], () => void loadMessages());
  watch([domain, () => route.query[LANGUAGE_QUERY]], ([next], [previous]) => {
    if (next !== '' && (next !== previous || !loading.value)) void open();
  });

  onMounted(() => {
    leaveGuard.track(TRANSLATION_LEAVE_KEY, () => changed.value);
    void open();
  });
  onBeforeUnmount(() => {
    clearTimeout(searchTimer);
    messagesRequest?.abort();
    leaveGuard.untrack(TRANSLATION_LEAVE_KEY);
  });
  // Le routeur ne protège pas un changement de langue sur le même écran
  onBeforeRouteUpdate((to) => to.query[LANGUAGE_QUERY] === route.query[LANGUAGE_QUERY] || leave.confirmLeave());

  return {
    domain,
    locale,
    locales,
    set,
    messages,
    total,
    loading,
    search,
    filter,
    page,
    itemsPerPage,
    draft,
    changed,
    errors,
    conflict,
    saving,
    valueOf: (message) => draft.value[message.key]?.value ?? servedValue(message),
    isPending: (message) => {
      const entry = draft.value[message.key];
      return entry !== undefined && entry.value !== entry.original;
    },
    theirs: (message) => {
      const entry = draft.value[message.key];
      return conflict.value && entry !== undefined && entry.original !== servedValue(message)
        ? servedValue(message)
        : null;
    },
    update(message, value): void {
      const entry = draft.value[message.key];
      draft.value = { ...draft.value, [message.key]: { value, original: entry?.original ?? servedValue(message) } };
    },
    undo(key): void {
      const { [key]: _removed, ...rest } = draft.value;
      draft.value = rest;
      errors.clear(key);
    },
    reset(): void {
      draft.value = {};
      errors.clearAll();
      conflict.value = false;
    },
    save,
    revert,
    openLocale(next): void {
      if (next !== locale.value) void router.push({ query: { ...route.query, [LANGUAGE_QUERY]: next } });
    },
    keepMine(): void {
      const loaded = new Map(messages.value.map((message) => [message.key, message]));
      draft.value = Object.fromEntries(
        Object.entries(draft.value).map(([key, entry]) => {
          const message = loaded.get(key);
          return [key, message ? { ...entry, original: servedValue(message) } : entry];
        })
      );
      conflict.value = false;
    },
    dropMine(): void {
      draft.value = {};
      errors.clearAll();
      conflict.value = false;
    },
  };
}
