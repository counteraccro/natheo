/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Compte de l'utilisateur de la session : profil enregistré avec son ETag, avatar, mot de passe, aide de 1re
 * connexion masquée et fermeture du compte (désactivation, suppression), suivie de la déconnexion
 */
import { onMounted, ref, type Ref } from 'vue';
import { notify } from '@/vue/Composables/Global/toast';
import { toApiError, notifyApiError } from '@/vue/Composables/Global/Api/notifyApiError';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useAdminResource, type AdminResource } from '@/vue/Composables/Admin/useAdminResource';
import { useConfirm } from '@/vue/Composables/Admin/useConfirm';
import { useFormErrors, violationsFrom } from '@/vue/Composables/Admin/Ui/useFormErrors';
import type { FormErrors } from '@/ts/Admin/Ui/Form/UiForm.type';
import type { AdminAccount, AdminAccountProfile } from '@/ts/Admin/Api/AdminAccount.type';

/** Compte de l'utilisateur, ressource unique */
export const ACCOUNT_RESOURCE = '/admin/account';

/** Types d'image acceptés pour l'avatar */
export const AVATAR_ACCEPT = 'image/gif,image/jpeg,image/png';

/** Opération de l'aide de 1re connexion, celle du tableau de bord */
const SETUP_GUIDE_OPERATION = 'admin_setup_guide_get';

export interface AccountPasswordForm {
  currentPassword: string;
  password: string;
}

export interface Account {
  /** Profil de l'utilisateur, formulaire suivi par la confirmation de départ */
  resource: AdminResource<AdminAccount>;
  /** Adresse de l'avatar, tenue à part du formulaire du profil */
  avatar: Ref<string | null>;
  /** Envoi ou retrait de l'avatar en cours */
  avatarBusy: Ref<boolean>;
  /** Erreurs de l'envoi de l'avatar (champ file) */
  avatarErrors: FormErrors;
  password: Ref<AccountPasswordForm>;
  passwordSaving: Ref<boolean>;
  passwordErrors: FormErrors;
  /** Aide de 1re connexion masquée (true) ou réaffichée depuis l'écran (false), null si elle n'était pas masquée */
  guideDismissed: Ref<boolean | null>;
  guideBusy: Ref<boolean>;
  closing: Ref<boolean>;
  saveProfile(): Promise<void>;
  uploadAvatar(file: File): Promise<void>;
  removeAvatar(): Promise<void>;
  changePassword(): Promise<void>;
  showGuide(): Promise<void>;
  disable(): Promise<void>;
  remove(): Promise<void>;
}

/**
 * Compte de l'écran Mon compte, lu au montage
 */
export function useAccount(): Account {
  const { api, t, bootstrap, can, leave } = useAdminContext();
  const { confirm } = useConfirm();
  const resource = useAdminResource<AdminAccount>('/admin', 'account', { leaveKey: 'account:profile' });
  const avatar = ref<string | null>(null);
  const avatarBusy = ref(false);
  const avatarErrors = useFormErrors();
  const password = ref<AccountPasswordForm>({ currentPassword: '', password: '' });
  const passwordSaving = ref(false);
  const passwordErrors = useFormErrors();
  const guideDismissed = ref<boolean | null>(null);
  const guideBusy = ref(false);
  const closing = ref(false);

  const showAvatar = (url: string | null): void => {
    avatar.value = url;
    bootstrap.user.avatar = url;
  };

  const fail = (caught: unknown, errors?: FormErrors): void => {
    const error = toApiError(caught);
    if (error.status === 422 && errors) {
      errors.set(violationsFrom(error.body));
      return;
    }
    notifyApiError(error);
  };

  /** L'avatar et le mot de passe changent la date du compte, donc son ETag : relu sans toucher au formulaire */
  const refreshVersion = async (): Promise<void> => {
    try {
      resource.etag.value = (await api.getResource<AdminAccount>(ACCOUNT_RESOURCE)).etag;
    } catch {
      // Le prochain enregistrement du profil signalera le conflit
    }
  };

  const loadGuide = async (): Promise<void> => {
    if (!can.canOperation(SETUP_GUIDE_OPERATION)) return;
    try {
      guideDismissed.value = (await api.get<{ dismissed: boolean }>('/admin/setup_guide')).dismissed ? true : null;
    } catch {
      guideDismissed.value = null;
    }
  };

  /** Ferme le compte puis déconnecte ; la session de l'utilisateur est déjà close côté serveur */
  const close = async (write: () => Promise<unknown>, success: string): Promise<void> => {
    closing.value = true;
    try {
      await write();
      notify('success', success);
      leave.allowUnload();
      window.location.assign(bootstrap.urls.logout);
    } catch (caught) {
      fail(caught);
      closing.value = false;
    }
  };

  onMounted(async () => {
    await resource.load();
    if (resource.data.value !== null) showAvatar(resource.data.value.avatar);
    await loadGuide();
  });

  return {
    resource,
    avatar,
    avatarBusy,
    avatarErrors,
    password,
    passwordSaving,
    passwordErrors,
    guideDismissed,
    guideBusy,
    closing,
    async saveProfile(): Promise<void> {
      const data = resource.data.value;
      if (data === null) return;
      const profile: AdminAccountProfile = {
        login: data.login,
        firstname: data.firstname,
        lastname: data.lastname,
        description: data.description,
      };
      if (await resource.save(profile)) notify('success', t('user.account.notify_profile_saved'));
    },
    async uploadAvatar(file: File): Promise<void> {
      const form = new FormData();
      form.append('file', file);
      avatarBusy.value = true;
      avatarErrors.clearAll();
      try {
        showAvatar((await api.upload<{ avatar: string | null }>('/admin/account_avatar', form)).avatar);
        notify('success', t('user.account.notify_avatar_saved'));
        await refreshVersion();
      } catch (caught) {
        fail(caught, avatarErrors);
      } finally {
        avatarBusy.value = false;
      }
    },
    async removeAvatar(): Promise<void> {
      avatarBusy.value = true;
      avatarErrors.clearAll();
      try {
        await api.delete('/admin/account_avatar');
        showAvatar(null);
        notify('success', t('user.account.notify_avatar_removed'));
        await refreshVersion();
      } catch (caught) {
        fail(caught);
      } finally {
        avatarBusy.value = false;
      }
    },
    async changePassword(): Promise<void> {
      passwordSaving.value = true;
      passwordErrors.clearAll();
      try {
        await api.patch('/admin/account_password', password.value);
        password.value = { currentPassword: '', password: '' };
        notify('success', t('user.account.notify_password_saved'));
        await refreshVersion();
      } catch (caught) {
        fail(caught, passwordErrors);
      } finally {
        passwordSaving.value = false;
      }
    },
    async showGuide(): Promise<void> {
      guideBusy.value = true;
      try {
        guideDismissed.value = (
          await api.patch<{ dismissed: boolean }>('/admin/setup_guide', { dismissed: false })
        ).dismissed;
        notify('success', t('user.account.notify_guide_shown'));
      } catch (caught) {
        fail(caught);
      } finally {
        guideBusy.value = false;
      }
    },
    async disable(): Promise<void> {
      const confirmed = await confirm({
        title: t('user.account.confirm_disable'),
        message: t('user.account.confirm_disable_detail'),
        tone: 'danger',
        icon: 'ban',
        confirmLabel: t('user.account.disable_button'),
        confirmIcon: 'ban',
      });
      if (!confirmed) return;
      await close(
        () => api.patch(ACCOUNT_RESOURCE, { disabled: true }, { ifMatch: resource.etag.value }),
        t('user.account.notify_disabled')
      );
    },
    async remove(): Promise<void> {
      const userDeletion = bootstrap.options.userDeletion ?? 'delete';
      const confirmed = await confirm({
        title: t('user.account.confirm_delete', { userDeletion }),
        message: t('user.account.delete_help', { userDeletion }),
        tone: 'danger',
        icon: userDeletion === 'anonymize' ? 'eye-slash' : 'trash',
        confirmLabel: t('user.account.delete_button', { userDeletion }),
        confirmIcon: userDeletion === 'anonymize' ? 'eye-slash' : 'trash',
      });
      if (!confirmed) return;
      await close(
        () => api.delete(ACCOUNT_RESOURCE, { ifMatch: resource.etag.value }),
        t('user.account.notify_deleted', { userDeletion })
      );
    },
  };
}
