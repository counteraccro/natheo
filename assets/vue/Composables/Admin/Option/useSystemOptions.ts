/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Options système classées par catégorie, catégorie ouverte lue dans ?category= : un interrupteur ou une liste est
 * enregistré dès le choix, les autres champs de la catégorie par son bouton Enregistrer, une requête par option
 * modifiée ; une valeur changée par un autre compte pendant la saisie est signalée sur son champ
 */
import { computed, onBeforeUnmount, onMounted, ref, shallowRef, watch, type ComputedRef, type Ref } from 'vue';
import { onBeforeRouteUpdate, useRoute, useRouter } from 'vue-router';
import { notify } from '@/vue/Composables/Global/toast';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { leaveGuard } from '@/vue/Composables/Admin/leaveGuard';
import { useConfirm } from '@/vue/Composables/Admin/useConfirm';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useFormErrors, violationsFrom } from '@/vue/Composables/Admin/Ui/useFormErrors';
import type { AdminOption, AdminOptionCategory, AdminOptionValue } from '@/ts/Admin/Api/AdminOption.type';
import type { ApiViolation, FormErrors } from '@/ts/Admin/Ui/Form/UiForm.type';

/** Clé de la protection de sortie */
export const SYSTEM_OPTIONS_LEAVE_KEY = 'system_options';
/** Option servie en lecture seule, modifiée par le bouton « Redemander à tous » */
export const CONSENT_RESET_OPTION = 'consent_reset_at';

const RESOURCE = '/admin/system_options';

export interface SystemOptions {
  loading: Ref<boolean>;
  categories: ComputedRef<AdminOptionCategory[]>;
  category: ComputedRef<AdminOptionCategory | null>;
  /** Options de la catégorie ouverte */
  options: ComputedRef<AdminOption[]>;
  /** Valeurs affichées de la catégorie ouverte, saisie comprise */
  draft: Ref<Record<string, AdminOptionValue>>;
  /** Options modifiées et non enregistrées */
  changed: ComputedRef<AdminOption[]>;
  /** La catégorie a des champs enregistrés par son bouton */
  hasForm: ComputedRef<boolean>;
  errors: FormErrors;
  /** Option dont la valeur a été changée par un autre compte, avec la valeur enregistrée */
  conflict: Ref<AdminOption | null>;
  /** Formulaire ou option en cours d'enregistrement */
  saving: Ref<boolean>;
  /** Dernière option enregistrée dès le choix, pour sa mention « Enregistré » */
  saved: Ref<string | null>;
  isImmediate(option: AdminOption): boolean;
  open(id: string): void;
  update(option: AdminOption, value: AdminOptionValue): void;
  save(): Promise<void>;
  reset(): void;
  keepMine(): Promise<void>;
  takeTheirs(): void;
  resetConsent(): Promise<void>;
}

/** Valeur enregistrée d'une option, textes par langue pour une option traduisible */
export function storedValue(option: AdminOption): AdminOptionValue {
  return option.translations.length > 0
    ? Object.fromEntries(option.translations.map((translation) => [translation.locale, translation.value]))
    : (option.value ?? '');
}

/** Corps de la requête PATCH d'une option */
export function patchBody(value: AdminOptionValue): object {
  return typeof value === 'object'
    ? { translations: Object.entries(value).map(([locale, text]) => ({ locale, value: text })) }
    : { value };
}

const same = (a: AdminOptionValue, b: AdminOptionValue): boolean => JSON.stringify(a) === JSON.stringify(b);

/** Interrupteurs et listes sont enregistrés dès le choix */
export const isImmediate = (option: AdminOption): boolean => option.type === 'boolean' || option.type === 'choice';

export function useSystemOptions(): SystemOptions {
  const { api, t, leave } = useAdminContext();
  const { confirm } = useConfirm();
  const route = useRoute();
  const router = useRouter();

  const all = shallowRef<AdminOption[]>([]);
  const loading = ref(true);
  const draft = ref<Record<string, AdminOptionValue>>({});
  const errors = useFormErrors();
  const conflict = ref<AdminOption | null>(null);
  const saving = ref(false);
  const saved = ref<string | null>(null);

  const categories = computed(() =>
    all.value
      .map((option) => option.category)
      .filter((category, index, list) => list.findIndex((other) => other.id === category.id) === index)
      .sort((a, b) => a.position - b.position)
  );
  const category = computed(
    () => categories.value.find((candidate) => candidate.id === route.query.category) ?? categories.value[0] ?? null
  );
  const options = computed(() => all.value.filter((option) => option.category.id === category.value?.id));
  const inForm = (option: AdminOption): boolean =>
    !isImmediate(option) && option.permissions.edit && option.id !== CONSENT_RESET_OPTION;
  const changed = computed(() =>
    options.value.filter(
      (option) => inForm(option) && option.id in draft.value && !same(draft.value[option.id], storedValue(option))
    )
  );
  const hasForm = computed(() => options.value.some(inForm));

  const loadDraft = (): void => {
    draft.value = Object.fromEntries(options.value.map((option) => [option.id, storedValue(option)]));
    errors.clearAll();
    conflict.value = null;
    saved.value = null;
  };
  const replace = (option: AdminOption): void => {
    all.value = all.value.map((candidate) => (candidate.id === option.id ? option : candidate));
  };
  const failure = (caught: unknown): ApiError => (caught instanceof ApiError ? caught : ApiError.fromNetwork(caught));
  const path = (option: AdminOption): string => `${RESOURCE}/${option.id}`;
  // Lu hors du flot de contrôle : write() le renseigne pendant un await
  const conflictId = (): string | null => conflict.value?.id ?? null;

  /**
   * Enregistre une option si sa valeur n'a pas changé depuis sa lecture, sauf si force
   * @returns violations de la valeur, vide si elle est enregistrée ou en conflit
   */
  const write = async (option: AdminOption, value: AdminOptionValue, force = false): Promise<ApiViolation[]> => {
    const current = await api.getResource<AdminOption>(path(option));
    if (!force && !same(storedValue(current.data), storedValue(option))) {
      conflict.value = current.data;
      return [];
    }
    try {
      const updated = await api.patch<AdminOption>(path(option), patchBody(value), { ifMatch: current.etag });
      replace(updated);
      draft.value = { ...draft.value, [option.id]: storedValue(updated) };
      return [];
    } catch (caught) {
      const error = failure(caught);
      if (error.status === 412) {
        conflict.value = (await api.getResource<AdminOption>(path(option))).data;
        return [];
      }
      if (error.status === 422) {
        return violationsFrom(error.body).map((violation) => ({ ...violation, propertyPath: option.id }));
      }
      throw error;
    }
  };

  const saveNow = async (option: AdminOption, value: AdminOptionValue, force = false): Promise<void> => {
    saving.value = true;
    saved.value = null;
    conflict.value = null;
    errors.clear(option.id);
    try {
      const violations = await write(option, value, force);
      if (violations.length > 0) errors.set(violations);
      else if (conflictId() === null) saved.value = option.id;
    } catch (caught) {
      const error = failure(caught);
      notify('danger', error.title, error.detail ?? undefined);
    } finally {
      // Une valeur refusée revient à la valeur enregistrée
      if (saved.value !== option.id && conflictId() === null) {
        draft.value = { ...draft.value, [option.id]: storedValue(all.value.find((o) => o.id === option.id) ?? option) };
      }
      saving.value = false;
    }
  };

  const save = async (): Promise<void> => {
    if (saving.value || changed.value.length === 0) return;
    saving.value = true;
    conflict.value = null;
    saved.value = null;
    const violations: ApiViolation[] = [];
    let count = 0;
    try {
      for (const option of changed.value) {
        const found = await write(option, draft.value[option.id]);
        violations.push(...found);
        if (found.length === 0 && conflictId() !== option.id) count++;
      }
    } catch (caught) {
      const error = failure(caught);
      notify('danger', error.title, error.detail ?? undefined);
    } finally {
      saving.value = false;
    }
    errors.set(violations);
    if (count > 0) notify('success', t('option_system.screen.saved_count', { count }));
  };

  onMounted(async () => {
    leaveGuard.track(SYSTEM_OPTIONS_LEAVE_KEY, () => changed.value.map((option) => option.id));
    try {
      all.value = (await api.getCollection<AdminOption>(RESOURCE)).members;
      loadDraft();
    } catch (caught) {
      const error = failure(caught);
      notify('danger', error.title, error.detail ?? undefined);
    } finally {
      loading.value = false;
    }
  });
  onBeforeUnmount(() => leaveGuard.untrack(SYSTEM_OPTIONS_LEAVE_KEY));
  // Le routeur ne protège pas un changement de paramètre sur le même écran
  onBeforeRouteUpdate((to, from) => to.query.category === from.query.category || leave.confirmLeave());
  watch(() => category.value?.id, loadDraft);

  return {
    loading,
    categories,
    category,
    options,
    draft,
    changed,
    hasForm,
    errors,
    conflict,
    saving,
    saved,
    isImmediate,
    open(id: string): void {
      void router.push({ query: { ...route.query, category: id } });
    },
    update(option: AdminOption, value: AdminOptionValue): void {
      draft.value = { ...draft.value, [option.id]: value };
      if (isImmediate(option)) void saveNow(option, value);
    },
    save,
    reset: loadDraft,
    async keepMine(): Promise<void> {
      const option = conflict.value;
      if (option === null) return;
      const mine = all.value.find((candidate) => candidate.id === option.id) ?? option;
      if (isImmediate(mine)) {
        await saveNow(mine, draft.value[mine.id], true);
        return;
      }
      saving.value = true;
      conflict.value = null;
      try {
        const violations = await write(mine, draft.value[mine.id], true);
        errors.set(violations);
        if (violations.length === 0) notify('success', t('option_system.screen.saved_count', { count: 1 }));
      } catch (caught) {
        const error = failure(caught);
        notify('danger', error.title, error.detail ?? undefined);
      } finally {
        saving.value = false;
      }
    },
    takeTheirs(): void {
      const option = conflict.value;
      if (option === null) return;
      replace(option);
      draft.value = { ...draft.value, [option.id]: storedValue(option) };
      conflict.value = null;
    },
    async resetConsent(): Promise<void> {
      const confirmed = await confirm({
        title: t('option_system.consent_reset.title'),
        message: t('option_system.consent_reset.body'),
        icon: 'refresh',
        confirmLabel: t('option_system.consent_reset.confirm'),
        confirmIcon: 'refresh',
      });
      if (!confirmed) return;
      try {
        const { resetAt } = await api.post<{ resetAt: string }>('/admin/consent_resets', {});
        const option = all.value.find((candidate) => candidate.id === CONSENT_RESET_OPTION);
        if (option) replace({ ...option, value: resetAt });
        notify('success', t('option_system.consent_reset.done'));
      } catch (caught) {
        const error = failure(caught);
        notify('danger', error.title, error.detail ?? undefined);
      }
    },
  };
}
