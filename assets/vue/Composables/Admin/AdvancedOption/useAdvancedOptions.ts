/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options avancées : état de l'environnement, changement d'environnement et remises à zéro confirmées par le nom
 * de la base, puis rechargement ou redirection
 */
import { ref, shallowRef, type Ref, type ShallowRef } from 'vue';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { notifyApiError, toApiError } from '@/vue/Composables/Global/Api/notifyApiError';
import { violationsFrom } from '@/vue/Composables/Admin/Ui/useFormErrors';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useConfirm, type ConfirmRequest } from '@/vue/Composables/Admin/useConfirm';
import { useCan } from '@/vue/Composables/Admin/useCan';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { Translator } from '@/vue/Composables/Admin/useTranslate';
import type {
  AdminAdvancedOptionAction,
  AdminAdvancedOptionActionName,
  AdminAdvancedOptions,
} from '@/ts/Admin/Api/AdminAdvancedOption.type';

export type AdvancedResetName = Exclude<AdminAdvancedOptionActionName, 'switch_environment'>;

/** Ce qui bloque une remise à zéro */
export type AdvancedResetLock = 'loading' | 'debug' | 'environment' | 'installation';

export interface AdvancedOptionsDeps {
  api: ApiClient;
  t: Translator['t'];
  confirm: (request: ConfirmRequest) => Promise<boolean>;
  canOperation: (operation: string) => boolean;
  /** Ouvre une adresse, null pour recharger la page ; remplacé dans les tests */
  navigate?: (url: string | null) => void;
}

export interface AdvancedOptions {
  state: ShallowRef<AdminAdvancedOptions | null>;
  /** Changement d'environnement et remises à zéro permis par les modules visibles */
  canAct: boolean;
  /** Action en cours */
  running: Ref<AdminAdvancedOptionActionName | null>;
  load(): Promise<void>;
  /** Raison du blocage d'une remise à zéro, null si elle est permise */
  resetLock(action: AdvancedResetName): AdvancedResetLock | null;
  switchEnvironment(): Promise<void>;
  /** Remise à zéro ; renvoie le message d'erreur de la confirmation, null si l'action est lancée ou a échoué */
  reset(action: AdvancedResetName, confirmation: string): Promise<string | null>;
}

/**
 * Ouvre l'adresse, ou recharge la page
 * @param url
 */
function navigateTo(url: string | null): void {
  if (url === null) window.location.reload();
  else window.location.assign(url);
}

/**
 * Crée l'état de l'écran
 * @param deps
 */
export function createAdvancedOptions(deps: AdvancedOptionsDeps): AdvancedOptions {
  const { api, t, confirm, canOperation } = deps;
  const navigate = deps.navigate ?? navigateTo;
  const state = shallowRef<AdminAdvancedOptions | null>(null);
  const running = ref<AdminAdvancedOptionActionName | null>(null);

  const fail = (caught: unknown): ApiError => {
    const error = toApiError(caught);
    return error.status === 422 ? error : notifyApiError(error);
  };
  const send = async (action: AdminAdvancedOptionActionName, confirmation?: string) =>
    api.post<AdminAdvancedOptionAction>('/admin/advanced_option_actions', { action, confirmation });

  return {
    state,
    canAct: canOperation('admin_advanced_option_action_post'),
    running,
    async load(): Promise<void> {
      try {
        state.value = await api.get<AdminAdvancedOptions>('/admin/advanced_options');
      } catch (caught) {
        fail(caught);
      }
    },
    resetLock(action: AdvancedResetName): AdvancedResetLock | null {
      const current = state.value;
      if (current === null) return 'loading';
      if (action === 'reset_data' ? current.resetDataAllowed : current.resetDatabaseAllowed) return null;
      if (!current.debug) return 'debug';
      return action === 'reset_data' ? 'environment' : 'installation';
    },
    async switchEnvironment(): Promise<void> {
      const current = state.value;
      if (current === null || running.value !== null) return;
      const toProd = current.environment === 'dev';
      const confirmed = await confirm({
        title: toProd ? t('advanced_options.dialog.switch_to_prod') : t('advanced_options.dialog.switch_to_dev'),
        message: t('advanced_options.dialog.switch_detail'),
        icon: 'refresh',
        confirmIcon: 'refresh',
        confirmLabel: t('advanced_options.dialog.switch_confirm'),
      });
      if (!confirmed) return;
      running.value = 'switch_environment';
      try {
        const result = await send('switch_environment');
        navigate(result.redirect);
      } catch (caught) {
        fail(caught);
        running.value = null;
      }
    },
    async reset(action: AdvancedResetName, confirmation: string): Promise<string | null> {
      if (running.value !== null) return null;
      running.value = action;
      try {
        const result = await send(action, confirmation);
        navigate(result.redirect);
        return null;
      } catch (caught) {
        const error = fail(caught);
        running.value = null;
        return error.status === 422 ? (violationsFrom(error.body)[0]?.message ?? error.title) : null;
      }
    },
  };
}

/**
 * Options avancées de l'écran, lues à l'appel
 */
export function useAdvancedOptions(): AdvancedOptions {
  const { api, t } = useAdminContext();
  const options = createAdvancedOptions({
    api,
    t,
    confirm: useConfirm().confirm,
    canOperation: useCan().canOperation,
  });
  void options.load();
  return options;
}
