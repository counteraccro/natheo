/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Éditeur d'une requête du gestionnaire SQL : requête enregistrée ou libre, exécution en lecture seule, schéma de
 * la base pour l'aide à la saisie, enregistrement, activation et suppression
 */
import { computed, ref, shallowRef, type ComputedRef, type Ref, type ShallowRef } from 'vue';
import { useRouter, type Router } from 'vue-router';
import { notify } from '@/vue/Composables/Global/toast';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { leaveGuard } from '@/vue/Composables/Admin/leaveGuard';
import { violationsFrom } from '@/vue/Composables/Admin/Ui/useFormErrors';
import { notifyResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useAdminResource, type AdminResource } from '@/vue/Composables/Admin/useAdminResource';
import { useConfirm, type ConfirmRequest } from '@/vue/Composables/Admin/useConfirm';
import { useCan } from '@/vue/Composables/Admin/useCan';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { Translator } from '@/vue/Composables/Admin/useTranslate';
import type { AdminSqlQuery, AdminSqlQueryExecution, AdminSqlQuerySchema } from '@/ts/Admin/Api/AdminSqlQuery.type';

export const SQL_QUERY_RESOURCE = '/admin/sql_queries';
export const SQL_QUERY_LEAVE_KEY = 'sql_query';

export interface SqlQueryEditorDeps {
  api: ApiClient;
  t: Translator['t'];
  router: Pick<Router, 'push' | 'replace'>;
  confirm: (request: ConfirmRequest) => Promise<boolean>;
  /** Vrai si l'opération est permise au compte */
  canOperation: (operation: string) => boolean;
}

export interface SqlQueryEditor {
  resource: AdminResource<AdminSqlQuery>;
  /** Requête enregistrée, false pour une requête libre */
  saved: ComputedRef<boolean>;
  /** Modifications non enregistrées */
  dirty: ComputedRef<boolean>;
  /** Requête introuvable (supprimée entre-temps) */
  missing: Ref<boolean>;
  schema: ShallowRef<AdminSqlQuerySchema | null>;
  running: Ref<boolean>;
  result: ShallowRef<AdminSqlQueryExecution | null>;
  /** Refus de la requête ou message de la base, null sans erreur */
  runError: Ref<string | null>;
  canSave: ComputedRef<boolean>;
  canToggle: ComputedRef<boolean>;
  canDelete: ComputedRef<boolean>;
  load(): Promise<void>;
  run(): Promise<void>;
  save(): Promise<void>;
  toggle(): Promise<void>;
  remove(): Promise<void>;
}

/**
 * Crée l'éditeur
 * @param resource requête, créée ou lue par l'écran
 * @param deps
 */
export function createSqlQueryEditor(resource: AdminResource<AdminSqlQuery>, deps: SqlQueryEditorDeps): SqlQueryEditor {
  const { api, t, router, confirm, canOperation } = deps;
  const missing = ref(false);
  const schema = shallowRef<AdminSqlQuerySchema | null>(null);
  const running = ref(false);
  const result = shallowRef<AdminSqlQueryExecution | null>(null);
  const runError = ref<string | null>(null);

  const saved = computed(() => resource.id.value !== null);
  const item = computed(() => resource.data.value);
  const allowed = (action: 'edit' | 'disable' | 'delete', operation: string): boolean =>
    canOperation(operation) && item.value?.permissions?.[action] !== false;

  const fail = (caught: unknown): void => {
    const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
    notify('danger', error.title, error.detail ?? undefined);
  };
  const announce = (deleted: boolean = false): void =>
    notifyResourceChange(SQL_QUERY_RESOURCE, {
      ids: resource.id.value === null ? undefined : [resource.id.value],
      deleted,
    });

  return {
    resource,
    saved,
    dirty: computed(() => leaveGuard.isDirty(SQL_QUERY_LEAVE_KEY)),
    missing,
    schema,
    running,
    result,
    runError,
    canSave: computed(() =>
      saved.value ? allowed('edit', 'admin_sql_query_patch') : canOperation('admin_sql_query_post')
    ),
    canToggle: computed(() => saved.value && allowed('disable', 'admin_sql_query_patch')),
    canDelete: computed(() => saved.value && allowed('delete', 'admin_sql_query_delete')),
    async load(): Promise<void> {
      const reading = api.get<AdminSqlQuerySchema>('/admin/sql_query_schema').then(
        (value) => (schema.value = value),
        () => (schema.value = { platform: 'mysql', tables: [] })
      );
      await resource.load();
      if (resource.error.value?.status === 404) missing.value = true;
      await reading;
    },
    async run(): Promise<void> {
      const query = resource.data.value?.query ?? '';
      if (running.value || query.trim() === '') return;
      running.value = true;
      runError.value = null;
      try {
        result.value = await api.post<AdminSqlQueryExecution>('/admin/sql_query_executions', { query });
      } catch (caught) {
        result.value = null;
        const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
        const violations = violationsFrom(error.body);
        if (error.status === 422 && violations.length > 0) runError.value = violations[0].message;
        else fail(error);
      } finally {
        running.value = false;
      }
    },
    async save(): Promise<void> {
      const data = resource.data.value;
      if (data === null) return;
      const creating = !saved.value;
      const stored = await resource.save({ name: data.name, query: data.query });
      if (stored === null) return;
      announce();
      notify(
        'success',
        creating
          ? t('sql_manager.notify.created', { label: stored.name })
          : t('sql_manager.notify.saved', { label: stored.name })
      );
      if (creating) await router.replace({ name: 'sql_manager_edit', params: { id: String(stored.id) } });
    },
    async toggle(): Promise<void> {
      const data = resource.data.value;
      if (data === null || !saved.value) return;
      const disabled = !data.disabled;
      if (
        disabled &&
        !(await confirm({
          title: t('sql_manager.dialog.confirm_disable', { label: data.name }),
          icon: 'ban',
        }))
      ) {
        return;
      }
      try {
        const updated = await api.patchResource<AdminSqlQuery>(
          `${SQL_QUERY_RESOURCE}/${resource.id.value}`,
          { disabled },
          { ifMatch: resource.etag.value }
        );
        // Seul le statut change : nom et requête en cours de saisie sont gardés
        leaveGuard.amend(SQL_QUERY_LEAVE_KEY, (value) => {
          value.disabled = updated.data.disabled;
          value.updatedAt = updated.data.updatedAt;
        });
        resource.etag.value = updated.etag;
        announce();
        notify(
          'success',
          disabled
            ? t('sql_manager.notify.disabled', { label: data.name })
            : t('sql_manager.notify.enabled', { label: data.name })
        );
      } catch (caught) {
        if (caught instanceof ApiError && caught.status === 412) resource.conflict.value = true;
        fail(caught);
      }
    },
    async remove(): Promise<void> {
      const data = resource.data.value;
      if (data === null || !saved.value) return;
      const confirmed = await confirm({
        title: t('sql_manager.dialog.confirm_delete', { label: data.name }),
        message: t('sql_manager.dialog.delete_detail'),
        tone: 'danger',
        icon: 'trash',
        confirmIcon: 'trash',
      });
      if (!confirmed || !(await resource.remove())) return;
      announce(true);
      notify('success', t('sql_manager.notify.deleted', { label: data.name }));
      await router.push({ name: 'sql_manager_index' });
    },
  };
}

/**
 * Éditeur de l'écran, requête lue ou créée à l'appel
 * @param id identifiant de la requête, null pour une requête libre
 */
export function useSqlQueryEditor(id: string | null): SqlQueryEditor {
  const { api, t } = useAdminContext();
  const resource = useAdminResource<AdminSqlQuery>(SQL_QUERY_RESOURCE, id, {
    leaveKey: SQL_QUERY_LEAVE_KEY,
    initial: () =>
      ({
        id: 0,
        name: '',
        query: '',
        disabled: false,
        author: null,
        createdAt: null,
        updatedAt: null,
      }) as AdminSqlQuery,
  });
  const editor = createSqlQueryEditor(resource, {
    api,
    t,
    router: useRouter(),
    confirm: useConfirm().confirm,
    canOperation: useCan().canOperation,
  });
  void editor.load();
  return editor;
}
