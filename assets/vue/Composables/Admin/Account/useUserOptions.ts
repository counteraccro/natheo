/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options de l'utilisateur de la session, classées par catégorie : chaque choix est enregistré aussitôt, la langue
 * recharge l'application dans la langue choisie et la disposition passe par le choix du thème
 */
import { computed, onMounted, ref, shallowRef, type ComputedRef, type Ref, type ShallowRef } from 'vue';
import { notify } from '@/vue/Composables/Global/toast';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useAdminThemeChoice } from '@/vue/Composables/Admin/useAdminThemeChoice';
import type { AdminUserOption, AdminUserOptionCategory } from '@/ts/Admin/Api/AdminAccount.type';

/** Option de la langue du back-office */
export const LANGUAGE_OPTION = 'ou_default_language';
/** Option de la disposition (thème) du back-office */
export const THEME_OPTION = 'ou_admin_theme';
/** Option du nombre d'éléments par page des listes */
const ITEMS_PER_PAGE_OPTION = 'ou_nb_element';

export interface UserOptionGroup {
  category: AdminUserOptionCategory | null;
  options: AdminUserOption[];
}

export interface UserOptions {
  groups: ComputedRef<UserOptionGroup[]>;
  loading: Ref<boolean>;
  /** Option en cours d'enregistrement */
  saving: Ref<string | null>;
  /** Dernière option enregistrée, pour sa mention « Enregistré » */
  saved: Ref<string | null>;
  options: ShallowRef<AdminUserOption[]>;
  save(option: AdminUserOption, value: string): Promise<void>;
}

/**
 * Adresse de la page courante dans une autre langue du back-office
 * @param basePath /admin/<langue>/ de la page courante
 * @param locale langue choisie
 * @param location adresse courante
 */
export function localizedLocation(basePath: string, locale: string, location: Location | URL): string {
  const target = basePath.replace(/\/[^/]+\/$/, `/${locale}/`);
  const path = location.pathname.startsWith(basePath)
    ? target + location.pathname.slice(basePath.length)
    : location.pathname;
  return path + location.search + location.hash;
}

/**
 * Options de l'écran Mes options, lues au montage
 */
export function useUserOptions(): UserOptions {
  const { api, bootstrap, leave } = useAdminContext();
  const themeChoice = useAdminThemeChoice();
  const options = shallowRef<AdminUserOption[]>([]);
  const loading = ref(true);
  const saving = ref<string | null>(null);
  const saved = ref<string | null>(null);

  const groups = computed(() =>
    options.value.reduce<UserOptionGroup[]>((list, option) => {
      const group = list.find((candidate) => candidate.category?.id === option.category?.id);
      if (group) group.options.push(option);
      else list.push({ category: option.category, options: [option] });
      return list;
    }, [])
  );

  const replace = (option: AdminUserOption): void => {
    options.value = options.value.map((candidate) => (candidate.id === option.id ? option : candidate));
  };

  onMounted(async () => {
    try {
      options.value = (await api.getCollection<AdminUserOption>('/admin/user_options')).members;
    } catch (caught) {
      const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
      notify('danger', error.title, error.detail ?? undefined);
    } finally {
      loading.value = false;
    }
  });

  return {
    groups,
    loading,
    saving,
    saved,
    options,
    async save(option: AdminUserOption, value: string): Promise<void> {
      if (value === option.value || saving.value !== null) return;
      if (option.id === THEME_OPTION) {
        saving.value = option.id;
        if (!(await themeChoice.choose(value))) saving.value = null;
        return;
      }
      saving.value = option.id;
      saved.value = null;
      try {
        const path = `/admin/user_options/${option.id}`;
        const current = await api.getResource<AdminUserOption>(path);
        replace(await api.patch<AdminUserOption>(path, { value }, { ifMatch: current.etag }));
        if (option.id === LANGUAGE_OPTION) {
          leave.allowUnload();
          window.location.assign(localizedLocation(bootstrap.basePath, value, window.location));
          return;
        }
        if (option.id === ITEMS_PER_PAGE_OPTION) bootstrap.options.itemsPerPage = Number(value);
        saved.value = option.id;
      } catch (caught) {
        const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
        notify('danger', error.title, error.detail ?? undefined);
        // La liste garde la valeur enregistrée
        options.value = [...options.value];
      } finally {
        saving.value = null;
      }
    },
  };
}
