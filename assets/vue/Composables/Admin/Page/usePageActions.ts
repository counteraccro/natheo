/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Actions de l'éditeur de page selon son état et les droits : principales (créer, enregistrer, publier, soumettre,
 * valider, refuser, retirer), secondaires (voir en ligne, abandonner le brouillon, activer, archiver) et suppression,
 * avec leurs confirmations et notifications ; état de la sauvegarde automatique
 */
import { computed, ref, type ComputedRef, type Ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { notify } from '@/vue/Composables/Global/toast';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useConfirm } from '@/vue/Composables/Admin/useConfirm';
import { formatDateTime } from '@/vue/Composables/Admin/Screen/screenFormat';
import type { PageEditorContext } from '@/vue/Composables/Admin/Page/usePageEditor';
import type { ButtonVariant } from '@/ts/Admin/Ui/Form/UiButton.type';
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';
import type { AdminPageValidationDecision } from '@/ts/Admin/Api/AdminPage.type';

/** Action affichée en bouton ou en entrée de menu */
export interface PageAction {
  id: string;
  label: string;
  icon: IconName;
  variant?: ButtonVariant;
  danger?: boolean;
  /** Bouton d'envoi du formulaire de l'éditeur */
  submit?: boolean;
  /** Lien ouvert dans un nouvel onglet */
  href?: string;
  loading?: boolean;
  disabled?: boolean;
  run?: () => void;
}

export type AutosaveTone = 'success' | 'warning' | 'danger';

export interface PageActions {
  back: () => void;
  /** Sauvegarde automatique affichée : création ou page modifiable */
  showsAutosave: ComputedRef<boolean>;
  autosaveText: ComputedRef<string>;
  autosaveTone: ComputedRef<AutosaveTone>;
  /** Actions principales selon l'état, la dernière étant la plus importante */
  main: ComputedRef<PageAction[]>;
  preview: ComputedRef<PageAction | null>;
  /** Actions moins fréquentes, sans la suppression */
  secondary: ComputedRef<PageAction[]>;
  remove: ComputedRef<PageAction | null>;
  /** Dialogue de refus ouvert */
  refusing: Ref<boolean>;
  busy: ComputedRef<boolean>;
  refuse: (reason: string) => Promise<void>;
}

/**
 * Actions de l'éditeur, à créer une fois par écran : le dialogue de refus est rendu par l'écran
 * @param context éditeur de l'écran
 */
export function usePageActions(context: PageEditorContext): PageActions {
  const { t, bootstrap } = useAdminContext();
  const { confirm } = useConfirm();
  const route = useRoute();
  const router = useRouter();
  const { editor, locale } = context;
  const page = computed(() => editor.page.value);
  const busy = computed(() => editor.busy.value);
  const isNew = computed(() => editor.id.value === null);
  const refusing = ref(false);

  const label = (): string => page.value?.title ?? '';
  const link = computed(() => page.value?.links.find((item) => item.locale === locale.value) ?? page.value?.links[0]);
  const pending = computed(() => page.value?.validationStatus === 'pending');
  const editable = computed(() => !isNew.value && !editor.readOnly.value);
  const live = computed(() => page.value?.status === 'publish');

  const back = (): void => void router.push({ name: 'page_index', query: route.query });

  const autosaveText = computed(() => {
    switch (editor.autosave.value) {
      case 'pending':
        return t('page.actions.autosave_pending');
      case 'saved':
        return t('page.actions.autosave_saved', { date: formatDateTime(editor.autosavedAt.value, bootstrap.locale) });
      case 'error':
        return t('page.actions.autosave_error');
      default:
        return editor.dirty.value ? t('page.actions.dirty') : t('page.actions.clean');
    }
  });
  const autosaveTone = computed<AutosaveTone>(() => {
    const state = editor.autosave.value;
    if (state === 'error') return 'danger';
    if (state === 'pending' || (state === 'idle' && editor.dirty.value)) return 'warning';
    return 'success';
  });

  const publish = async (): Promise<void> => {
    const ok = await confirm({
      title: t('page.dialog.publish_title', { label: label() }),
      message: live.value ? t('page.dialog.publish_draft_text') : t('page.dialog.publish_text'),
      confirmLabel: t('page.dialog.publish_confirm'),
      confirmIcon: 'globe',
    });
    if (ok && (await editor.publish())) notify('success', t('page.notify.published', { label: label() }));
  };

  const decide = async (decision: AdminPageValidationDecision, reason?: string): Promise<void> => {
    if (decision === 'submit' || decision === 'approve') {
      const submitting = decision === 'submit';
      const ok = await confirm({
        title: submitting
          ? t('page.dialog.submit_title', { label: label() })
          : t('page.dialog.approve_title', { label: label() }),
        message: submitting ? t('page.dialog.submit_text') : t('page.dialog.approve_text'),
        confirmLabel: submitting ? t('page.dialog.submit_confirm') : t('page.dialog.approve_confirm'),
        confirmIcon: submitting ? 'send' : 'check',
      });
      if (!ok) return;
    }
    if (await editor.decide(decision, reason)) {
      refusing.value = false;
      const messages: Record<AdminPageValidationDecision, string> = {
        submit: t('page.notify.submitted', { label: label() }),
        withdraw: t('page.notify.withdrawn', { label: label() }),
        approve: t('page.notify.approved', { label: label() }),
        refuse: t('page.notify.refused', { label: label() }),
      };
      notify('success', messages[decision]);
    }
  };

  const discard = async (): Promise<void> => {
    const ok = await confirm({
      title: t('page.dialog.discard_title'),
      message: t('page.dialog.discard_text'),
      tone: 'danger',
      confirmLabel: t('page.dialog.discard_confirm'),
      confirmIcon: 'eraser',
    });
    if (ok && (await editor.discardDraft())) notify('success', t('page.notify.draft_discarded', { label: label() }));
  };

  const toggle = async (): Promise<void> => {
    const disabling = !page.value!.disabled;
    if (disabling) {
      const ok = await confirm({
        title: t('page.dialog.confirm_disable', { label: label() }),
        tone: 'danger',
        confirmLabel: t('page.dialog.disable_confirm'),
        confirmIcon: 'ban',
      });
      if (!ok) return;
    }
    if (await editor.patchState({ disabled: disabling })) {
      notify(
        'success',
        disabling ? t('page.notify.disabled', { label: label() }) : t('page.notify.enabled', { label: label() })
      );
    }
  };

  const archive = async (): Promise<void> => {
    const ok = await confirm({
      title: t('page.dialog.confirm_archive', { label: label() }),
      tone: 'danger',
      confirmLabel: t('page.dialog.archive_confirm'),
      confirmIcon: 'archive',
    });
    if (ok && (await editor.patchState({ status: 'archived' }))) {
      notify('success', t('page.notify.archived', { label: label() }));
    }
  };

  const destroy = async (): Promise<void> => {
    const ok = await confirm({
      title: t('page.dialog.confirm_delete', { label: label() }),
      message: t('page.dialog.delete_text', { count: page.value?.commentCount ?? 0 }),
      tone: 'danger',
      confirmLabel: t('page.dialog.delete_confirm'),
      confirmIcon: 'trash',
    });
    if (!ok || !(await editor.remove())) return;
    notify('success', t('page.notify.deleted', { label: label() }));
    await router.push({ name: 'page_index', query: route.query });
  };

  const main = computed<PageAction[]>(() => {
    const current = page.value;
    if (isNew.value) {
      return [
        {
          id: 'create',
          label: t('page.actions.create'),
          icon: 'check',
          variant: 'primary',
          submit: true,
          loading: busy.value,
        },
      ];
    }
    if (current === null) return [];
    if (pending.value && current.can.validate) {
      return [
        {
          id: 'refuse',
          label: t('page.actions.refuse'),
          icon: 'x-circle',
          variant: 'danger-soft',
          disabled: busy.value,
          run: () => (refusing.value = true),
        },
        {
          id: 'approve',
          label: t('page.actions.approve'),
          icon: 'check',
          variant: 'primary',
          loading: busy.value,
          run: () => void decide('approve'),
        },
      ];
    }
    if (pending.value) {
      return current.permissions.edit
        ? [
            {
              id: 'withdraw',
              label: t('page.actions.withdraw'),
              icon: 'undo',
              loading: busy.value,
              run: () => void decide('withdraw'),
            },
          ]
        : [];
    }
    if (!editable.value) return [];
    const actions: PageAction[] = [
      {
        id: 'save',
        label: live.value ? t('page.actions.save_draft') : t('page.actions.save'),
        icon: 'check',
        submit: true,
        loading: busy.value,
      },
    ];
    const blocked = busy.value || !editor.publishable.value;
    if (current.can.publish) {
      actions.push({
        id: 'publish',
        label: live.value ? t('page.actions.publish_draft') : t('page.actions.publish'),
        icon: 'globe',
        variant: 'primary',
        disabled: blocked,
        run: () => void publish(),
      });
    } else if (current.can.submit) {
      actions.push({
        id: 'submit',
        label: t('page.actions.submit'),
        icon: 'send',
        variant: 'primary',
        disabled: blocked,
        run: () => void decide('submit'),
      });
    }
    return actions;
  });

  const preview = computed<PageAction | null>(() =>
    page.value && page.value.status !== 'archived' && link.value
      ? { id: 'preview', label: t('page.actions.preview'), icon: 'eye', href: link.value.preview }
      : null
  );

  const secondary = computed<PageAction[]>(() => {
    const current = page.value;
    if (current === null) return [];
    const actions: PageAction[] = [];
    if (live.value && link.value?.url) {
      actions.push({ id: 'view_online', label: t('page.actions.view_online'), icon: 'external', href: link.value.url });
    }
    if (current.hasDraft && editable.value) {
      actions.push({ id: 'discard', label: t('page.actions.discard'), icon: 'eraser', run: () => void discard() });
    }
    if (current.permissions.disable && !current.landingPage && current.status !== 'archived') {
      actions.push({
        id: 'toggle',
        label: current.disabled ? t('page.actions.enable') : t('page.actions.disable'),
        icon: current.disabled ? 'check-circle' : 'ban',
        run: () => void toggle(),
      });
    }
    if (editable.value && !current.landingPage && current.status !== 'archived') {
      actions.push({ id: 'archive', label: t('page.actions.archive'), icon: 'archive', run: () => void archive() });
    }
    return actions;
  });

  const remove = computed<PageAction | null>(() =>
    page.value && page.value.permissions.delete && !page.value.landingPage
      ? {
          id: 'delete',
          label: t('page.actions.delete'),
          icon: 'trash',
          variant: 'danger-soft',
          danger: true,
          disabled: busy.value,
          run: () => void destroy(),
        }
      : null
  );

  return {
    back,
    showsAutosave: computed(() => isNew.value || editable.value),
    autosaveText,
    autosaveTone,
    main,
    preview,
    secondary,
    remove,
    refusing,
    busy,
    refuse: (reason: string) => decide('refuse', reason),
  };
}
