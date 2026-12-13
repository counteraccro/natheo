/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Domaines de traduction et leur avancement par langue, filtrés par nom et par état ; relus après chaque
 * enregistrement de traductions
 */
import { computed, onBeforeUnmount, onMounted, ref, shallowRef, type ComputedRef, type Ref } from 'vue';
import { notify } from '@/vue/Composables/Global/toast';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { onResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import type { AdminTranslationDomain } from '@/ts/Admin/Api/AdminTranslation.type';

/** Collection annoncée après une écriture de traductions */
export const TRANSLATION_SETS = '/admin/translation_sets';

/** Tous, à traduire dans une langue, modifiés dans une langue */
export type TranslationDomainFilter = 'all' | 'untranslated' | 'overridden';

export interface TranslationDomains {
  loading: Ref<boolean>;
  search: Ref<string>;
  filter: Ref<TranslationDomainFilter>;
  /** Domaines de la recherche et du filtre */
  visible: ComputedRef<AdminTranslationDomain[]>;
  /** Nombre de domaines de chaque filtre */
  counts: ComputedRef<Record<TranslationDomainFilter, number>>;
}

/** Au moins une langue a des clés à traduire */
export const hasUntranslated = (domain: AdminTranslationDomain): boolean =>
  domain.locales.some((statistic) => statistic.untranslated > 0);

/** Au moins une langue a des modifications, orphelines comprises */
export const hasOverrides = (domain: AdminTranslationDomain): boolean =>
  domain.locales.some((statistic) => statistic.overridden + statistic.orphan > 0);

const FILTERS: Record<TranslationDomainFilter, (domain: AdminTranslationDomain) => boolean> = {
  all: () => true,
  untranslated: hasUntranslated,
  overridden: hasOverrides,
};

export function useTranslationDomains(): TranslationDomains {
  const { api } = useAdminContext();
  const domains = shallowRef<AdminTranslationDomain[]>([]);
  const loading = ref(true);
  const search = ref('');
  const filter = ref<TranslationDomainFilter>('all');

  const visible = computed(() => {
    const term = search.value.trim().toLowerCase();
    return domains.value.filter((domain) => FILTERS[filter.value](domain) && domain.domain.includes(term));
  });
  const counts = computed(() => ({
    all: domains.value.length,
    untranslated: domains.value.filter(hasUntranslated).length,
    overridden: domains.value.filter(hasOverrides).length,
  }));

  const load = async (): Promise<void> => {
    try {
      domains.value = (await api.getCollection<AdminTranslationDomain>('/admin/translation_domains')).members;
    } catch (caught) {
      const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
      notify('danger', error.title, error.detail ?? undefined);
    } finally {
      loading.value = false;
    }
  };

  let stop: (() => void) | null = null;
  onMounted(() => {
    stop = onResourceChange(TRANSLATION_SETS, () => void load());
    void load();
  });
  onBeforeUnmount(() => stop?.());

  return { loading, search, filter, visible, counts };
}
