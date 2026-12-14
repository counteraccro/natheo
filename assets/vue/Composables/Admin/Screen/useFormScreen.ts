/**
 * @author Gourdon Aymeric
 * @version 1.9
 * État et actions d'un écran de formulaire décrit par des données : lecture, champs par langue (recopie de la
 * langue de l'interface, cochée par défaut à la création), enregistrement, suppression, retour à la liste avec sa
 * recherche et ses filtres, rappel du module après une création, suivi des écritures faites ailleurs, actions du module
 */
import { computed, onScopeDispose, ref, shallowRef, type Component } from 'vue';
import { useRoute, useRouter, type LocationQuery, type Router } from 'vue-router';
import { notify } from '@/vue/Composables/Global/toast';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { toComponent } from '@/vue/Composables/Admin/Screen/adminTheme';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import { screenMessageParams } from '@/vue/Composables/Admin/Screen/screenFormat';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useConfirm, type ConfirmRequest } from '@/vue/Composables/Admin/useConfirm';
import { useAdminResource, type AdminResource } from '@/vue/Composables/Admin/useAdminResource';
import { leaveGuard } from '@/vue/Composables/Admin/leaveGuard';
import {
  changeConcerns,
  notifyResourceChange,
  onResourceChange,
  type ResourceChange,
} from '@/vue/Composables/Admin/Screen/resourceChanges';
import type { AdminCan } from '@/vue/Composables/Admin/useCan';
import type { Translator } from '@/vue/Composables/Admin/useTranslate';
import type {
  ComponentField,
  FormScreenDescriptor,
  FormScreenState,
  TranslationsField,
} from '@/ts/Admin/Screen/FormScreen.type';
import type { ScreenItem } from '@/ts/Admin/Screen/Screen.type';

type Row = Record<string, unknown>;

/**
 * Propriétés d'un composant envoyées à l'API
 * @param field
 */
export function submittedNames(field: ComponentField): string[] {
  return field.names ?? [field.name];
}

export interface FormScreenDeps<T> {
  t: Translator['t'];
  can: AdminCan;
  confirm: (request: ConfirmRequest) => Promise<boolean>;
  router: Pick<Router, 'push' | 'replace'>;
  resource: AdminResource<T>;
  locales: string[];
  currentLocale: string;
  /** Préfixe des IRI (/api/v2), pour serialize des composants */
  apiPrefix?: string;
  /** Adresse de la liste, reçue d'elle et rendue au retour */
  listQuery?: () => LocationQuery;
  /** Paramètres ajoutés à label dans les textes du module (screenMessageParams) */
  messageParams?: Record<string, string>;
  /** Client de l'API, pour les actions post */
  api?: ApiClient;
}

/**
 * Crée l'état de l'écran ; la lecture est lancée par l'appelant
 * @param descriptor
 * @param deps
 */
export function createFormScreen<T extends ScreenItem>(
  descriptor: FormScreenDescriptor<T>,
  deps: FormScreenDeps<T>
): FormScreenState<T> {
  const { t, can, confirm, router, resource, locales, currentLocale } = deps;
  const listQuery = deps.listQuery ?? (() => ({}));
  const iri = (collection: string, id: number | string): string => `${deps.apiPrefix ?? ''}${collection}/${id}`;
  const toList = (): Promise<unknown> => router.push({ name: descriptor.back, query: listQuery() });
  const data = (): Row => (resource.data.value ?? {}) as Row;
  const isNew = computed(() => resource.id.value === null);
  const rowsOf = (field: TranslationsField): Row[] => (data()[field.name] as Row[] | undefined) ?? [];
  const translation = (field: TranslationsField, locale: string): string =>
    String(rowsOf(field).find((row) => row.locale === locale)?.[field.field] ?? '');

  const write = (field: TranslationsField, locale: string, value: string): void => {
    const rows = rowsOf(field);
    const row = rows.find((candidate) => candidate.locale === locale);
    if (row) row[field.field] = value;
    else data()[field.name] = [...rows, { locale, [field.field]: value }];
  };

  const copyFields = descriptor.sections
    .flatMap((section) => section.fields)
    .filter((field): field is TranslationsField => field.type === 'translations' && field.copyFromCurrent === true);
  const copying = ref(isNew.value && copyFields.length > 0);
  const copyToOthers = (field: TranslationsField, value: string): void =>
    locales.filter((other) => other !== currentLocale).forEach((other) => write(field, other, value));

  const shown = computed(() =>
    descriptor.sections.filter((section) => section.on === undefined || (section.on === 'create') === isNew.value)
  );
  const sections = computed(() => shown.value.filter((section) => !section.wide));
  const wideSections = computed(() => shown.value.filter((section) => section.wide));

  /**
   * Données envoyées : champs affichés des sections affichées, lignes par langue dans l'ordre des langues du site,
   * propriétés des composants avec submit
   */
  const payload = (): Row => {
    const body: Row = {};
    shown.value
      .flatMap((section) => section.fields)
      .forEach((field) => {
        if (field.visibleWhen?.(data()) === false) return;
        if (field.type === 'component') {
          if (!field.submit) return;
          if (field.serialize) Object.assign(body, field.serialize(data(), iri));
          else submittedNames(field).forEach((name) => (body[name] = data()[name]));
          return;
        }
        if (field.type === 'date') {
          body[field.name] = String(data()[field.name] ?? '').slice(0, 10);
          return;
        }
        if (field.type === 'translations') {
          // Plusieurs champs d'une même liste : une ligne par langue avec chacun d'eux
          const rows = (body[field.name] as Row[] | undefined) ?? locales.map((locale) => ({ locale }));
          body[field.name] = rows.map((row) => ({ ...row, [field.field]: translation(field, String(row.locale)) }));
          return;
        }
        body[field.name] = data()[field.name];
      });
    return body;
  };

  const label = (): string => (resource.data.value ? descriptor.rowLabel(resource.data.value) : '');
  // created, confirmDelete et deleted sont exigés par defineFormScreen avec leur opération
  const message = (key: keyof FormScreenDescriptor['messages'], value: string): string =>
    t(descriptor.messages[key] ?? '', { ...deps.messageParams, label: value });

  const canEdit = computed(
    () =>
      isNew.value ||
      (descriptor.update !== undefined && can.can('edit', descriptor.update.operation, resource.data.value))
  );
  const mode = computed(() => (isNew.value ? 'create' : canEdit.value ? 'edit' : 'view'));

  const activeLocale = ref(currentLocale);
  const running = ref<string | null>(null);
  const dialog = shallowRef<Component | null>(null);
  const actions = computed(() =>
    isNew.value || resource.data.value === null
      ? []
      : (descriptor.actions ?? [])
          .filter((action) => can.canOperation(action.operation))
          .map((action) => ({ id: action.id, label: t(action.label), icon: action.icon }))
  );

  const deleteLabel = computed(() =>
    descriptor.messages.deleteLabel ? message('deleteLabel', label()) : t('admin_app.screen.action_delete')
  );

  return {
    descriptor,
    resource,
    isNew,
    iri,
    deleteLabel,
    title: computed(() =>
      isNew.value
        ? t(descriptor.title.create)
        : t(descriptor.title[mode.value], { id: String(resource.id.value), label: label() })
    ),
    description: computed(() => {
      const key = descriptor.description?.[mode.value];
      return key ? t(key) : '';
    }),
    sections,
    wideSections,
    locales,
    currentLocale,
    activeLocale,
    canEdit,
    canDelete: computed(
      () =>
        !isNew.value &&
        descriptor.delete !== undefined &&
        can.can('delete', descriptor.delete.operation, resource.data.value)
    ),
    dirty: computed(() => leaveGuard.isDirty(descriptor.leaveKey)),
    translation,
    copying,
    setCopying(value: boolean): void {
      copying.value = value;
      if (value) copyFields.forEach((field) => copyToOthers(field, translation(field, currentLocale)));
    },
    isCopied: (field: TranslationsField, locale: string): boolean =>
      copying.value && field.copyFromCurrent === true && locale !== currentLocale,
    setTranslation(field: TranslationsField, locale: string, value: string): void {
      if (copying.value && field.copyFromCurrent && locale === currentLocale) copyToOthers(field, value);
      write(field, locale, value);
    },
    translationPath(field: TranslationsField, locale: string): string {
      return `${field.name}[${locales.indexOf(locale)}].${field.field}`;
    },
    actions,
    running,
    async runAction(id: string): Promise<void> {
      const action = descriptor.actions?.find((candidate) => candidate.id === id);
      if (!action || !actions.value.some((button) => button.id === id) || running.value !== null) return;
      if (action.type === 'dialog') {
        dialog.value = toComponent(action.component);
        return;
      }
      running.value = id;
      try {
        await deps.api?.post(action.path, action.body(resource.data.value as T, { iri, locale: activeLocale.value }));
        notify('success', t(action.success, { ...deps.messageParams, label: label() }));
      } catch (caught) {
        const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
        notify('danger', error.title, error.detail ?? undefined);
      } finally {
        running.value = null;
      }
    },
    dialog,
    closeDialog(): void {
      dialog.value = null;
    },
    async save(): Promise<void> {
      const created = isNew.value;
      const saved = await resource.save(payload());
      if (saved === null) return;
      notifyResourceChange(descriptor.resource, { ids: [saved.id], source: resource });
      notify('success', message(created ? 'created' : 'saved', label()));
      if (created) await descriptor.afterCreate?.(saved);
      if (created && descriptor.editRoute) {
        await router.replace({ name: descriptor.editRoute, params: { id: String(saved.id) }, query: listQuery() });
      }
    },
    async remove(): Promise<void> {
      const confirmed = await confirm({
        title: message('confirmDelete', label()),
        message: descriptor.messages.deleteDetail
          ? message('deleteDetail', label())
          : t('admin_app.screen.confirm_irreversible'),
        tone: 'danger',
        icon: 'trash',
        confirmLabel: deleteLabel.value,
        confirmIcon: 'trash',
      });
      const deleted = label();
      const id = resource.id.value;
      if (confirmed && id !== null && (await resource.remove())) {
        notifyResourceChange(descriptor.resource, { ids: [id], deleted: true, source: resource });
        notify('success', message('deleted', deleted));
        await toList();
      }
    },
    reload: () => resource.load(),
    async externalChange(change: ResourceChange): Promise<void> {
      if (change.source === resource || isNew.value || !changeConcerns(change, resource.id.value)) return;
      if (change.deleted) {
        resource.dispose();
        await toList();
      } else if (leaveGuard.isDirty(descriptor.leaveKey)) {
        resource.conflict.value = true;
      } else {
        await resource.load();
      }
    },
    back(): void {
      void toList();
    },
  };
}

/**
 * État d'un écran de formulaire, lecture lancée
 * @param descriptor
 * @param id identifiant, null pour une création
 */
export function useFormScreen<T extends ScreenItem>(
  descriptor: FormScreenDescriptor<T>,
  id: string | number | null
): FormScreenState<T> {
  const { t, can, bootstrap, api } = useAdminContext();
  const route = useRoute();
  const resource = useAdminResource<T>(descriptor.resource, id, {
    initial: () => descriptor.initial(route.query) as T,
    leaveKey: descriptor.leaveKey,
  });
  const screen = createFormScreen(descriptor, {
    t,
    can,
    confirm: useConfirm().confirm,
    router: useRouter(),
    resource,
    locales: bootstrap.locales,
    currentLocale: bootstrap.locale,
    apiPrefix: bootstrap.api.prefix,
    listQuery: () => route.query,
    messageParams: { ...screenMessageParams(bootstrap.options), userEmail: bootstrap.user.email },
    api,
  });
  // Une action de la liste affichée à côté a modifié ou supprimé l'élément
  onScopeDispose(onResourceChange(descriptor.resource, (change) => void screen.externalChange(change)));
  void resource.load();
  return screen;
}
