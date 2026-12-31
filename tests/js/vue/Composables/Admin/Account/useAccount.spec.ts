import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useAccount, type Account } from '@/vue/Composables/Admin/Account/useAccount';
import { useConfirm } from '@/vue/Composables/Admin/useConfirm';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { notificationState } from '@/vue/Composables/Global/toast';
import { bootstrap } from '@tests/vue/Composables/Admin/support';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminBootstrap } from '@/ts/Admin/App/AdminBootstrap.type';
import type { AdminAccount } from '@/ts/Admin/Api/AdminAccount.type';

const accountOf = (values: Partial<AdminAccount> = {}): AdminAccount => ({
  id: 3,
  email: 'ada@natheo.fr',
  login: 'ada',
  firstname: 'Ada',
  lastname: 'Lovelace',
  description: null,
  role: 'admin',
  founder: false,
  avatar: null,
  lastLoginAt: null,
  createdAt: '2026-01-02T10:00:00+00:00',
  updatedAt: null,
  permissions: { edit: true, disable: true, delete: true },
  ...values,
});

async function setup(
  api: Partial<Record<keyof ApiClient, ReturnType<typeof vi.fn>>> = {},
  guide: boolean = true,
  data: AdminBootstrap = bootstrap()
) {
  let version = 1;
  const client = {
    getResource: vi.fn(() => Promise.resolve({ data: accountOf(), etag: `"v${version}"` })),
    get: vi.fn(() => Promise.resolve({ dismissed: true })),
    patchResource: vi.fn((_path: string, body: object) =>
      Promise.resolve({ data: { ...accountOf(), ...body }, etag: `"v${++version}"` })
    ),
    patch: vi.fn(() => Promise.resolve({ dismissed: false })),
    upload: vi.fn(() => {
      version++;
      return Promise.resolve({ avatar: '/uploads/avatar/a.png' });
    }),
    delete: vi.fn(() => Promise.resolve()),
    ...api,
  };
  const context = createAdminContext(data);
  Object.assign(context, {
    api: client as unknown as ApiClient,
    can: { ...context.can, canOperation: (name: string) => guide || name !== 'admin_setup_guide_get' },
  });
  let account!: Account;
  mount(
    defineComponent({
      setup() {
        account = useAccount();
        return () => h('div');
      },
    }),
    { global: { provide: { [ADMIN_CONTEXT as symbol]: context } } }
  );
  await flushPromises();
  return { account, client, context };
}

afterEach(() => {
  notificationState.items.splice(0);
  vi.restoreAllMocks();
});

describe('useAccount', () => {
  it('lit le compte, son avatar et l’état de l’aide de 1re connexion', async () => {
    const { account, client } = await setup();
    expect(client.getResource).toHaveBeenCalledWith('/admin/account');
    expect(account.resource.data.value?.login).toBe('ada');
    expect(account.guideDismissed.value).toBe(true);

    const shown = await setup({ get: vi.fn(() => Promise.resolve({ dismissed: false })) });
    expect(shown.account.guideDismissed.value).toBeNull();

    const hidden = await setup({}, false);
    expect(hidden.account.guideDismissed.value).toBeNull();
    expect(hidden.client.get).not.toHaveBeenCalled();
  });

  it('enregistre seulement les champs du profil avec la version lue', async () => {
    const { account, client } = await setup();
    account.resource.data.value!.login = 'ada.l';
    await account.saveProfile();
    expect(client.patchResource).toHaveBeenCalledWith(
      '/admin/account',
      { login: 'ada.l', firstname: 'Ada', lastname: 'Lovelace', description: null },
      { ifMatch: '"v1"' }
    );
    expect(notificationState.items[0]).toMatchObject({ type: 'success' });
  });

  it('relit la version du compte après l’envoi de l’avatar, sans toucher au formulaire', async () => {
    const { account, client } = await setup();
    account.resource.data.value!.firstname = 'Augusta';
    await account.uploadAvatar(new File(['x'], 'a.png', { type: 'image/png' }));
    expect((client.upload.mock.calls[0] as unknown[])[0]).toBe('/admin/account_avatar');
    expect(account.avatar.value).toBe('/uploads/avatar/a.png');
    expect(account.resource.etag.value).toBe('"v2"');
    expect(account.resource.data.value?.firstname).toBe('Augusta');
  });

  it('transmet au back-office l’avatar lu à l’ouverture, gardé si la lecture échoue', async () => {
    const read = await setup({
      getResource: vi.fn(() => Promise.resolve({ data: accountOf({ avatar: '/uploads/avatar/b.png' }), etag: '"v1"' })),
    });
    expect(read.context.bootstrap.user.avatar).toBe('/uploads/avatar/b.png');

    const data = bootstrap({ user: { ...bootstrap().user, avatar: '/uploads/avatar/a.png' } });
    const failed = await setup(
      { getResource: vi.fn(() => Promise.reject(new ApiError(500, 'Erreur', null))) },
      true,
      data
    );
    expect(failed.context.bootstrap.user.avatar).toBe('/uploads/avatar/a.png');
  });

  it('transmet au back-office l’avatar envoyé, puis son retrait', async () => {
    const { account, context } = await setup();
    await account.uploadAvatar(new File(['x'], 'a.png', { type: 'image/png' }));
    expect(context.bootstrap.user.avatar).toBe('/uploads/avatar/a.png');
    await account.removeAvatar();
    expect(context.bootstrap.user.avatar).toBeNull();
  });

  it('montre les règles manquantes du mot de passe renvoyées par l’API', async () => {
    const violations = [
      { propertyPath: 'password', message: 'Ajoutez une majuscule.' },
      { propertyPath: 'password', message: 'Ajoutez un chiffre.' },
    ];
    const { account } = await setup({
      patch: vi.fn(() => Promise.reject(new ApiError(422, 'Données invalides', null, { violations }))),
    });
    account.password.value = { currentPassword: 'old', password: 'abcdefgh' };
    await account.changePassword();
    expect(account.passwordErrors.messagesFor('password')).toEqual(['Ajoutez une majuscule.', 'Ajoutez un chiffre.']);
    expect(account.password.value.password).toBe('abcdefgh');
  });

  it('vide le formulaire du mot de passe après le changement', async () => {
    const { account, client } = await setup({ patch: vi.fn(() => Promise.resolve(undefined)) });
    account.password.value = { currentPassword: 'old', password: 'Nouveau-1' };
    await account.changePassword();
    expect(client.patch).toHaveBeenCalledWith('/admin/account_password', {
      currentPassword: 'old',
      password: 'Nouveau-1',
    });
    expect(account.password.value).toEqual({ currentPassword: '', password: '' });
  });

  it('réaffiche l’aide de 1re connexion', async () => {
    const { account, client } = await setup();
    await account.showGuide();
    expect(client.patch).toHaveBeenCalledWith('/admin/setup_guide', { dismissed: false });
    expect(account.guideDismissed.value).toBe(false);
  });

  it('désactive le compte après confirmation puis déconnecte', async () => {
    const assign = vi.fn();
    vi.spyOn(window, 'location', 'get').mockReturnValue({ ...window.location, assign } as Location);
    const { account, client, context } = await setup({ patch: vi.fn(() => Promise.resolve({})) });

    const refused = account.disable();
    useConfirm().answer(false);
    await refused;
    expect(client.patch).not.toHaveBeenCalled();

    const accepted = account.disable();
    useConfirm().answer(true);
    await accepted;
    expect(client.patch).toHaveBeenCalledWith('/admin/account', { disabled: true }, { ifMatch: '"v1"' });
    expect(assign).toHaveBeenCalledWith(context.bootstrap.urls.logout);
  });

  it('garde l’écran ouvert quand la fermeture est refusée', async () => {
    const assign = vi.fn();
    vi.spyOn(window, 'location', 'get').mockReturnValue({ ...window.location, assign } as Location);
    const { account } = await setup({
      delete: vi.fn(() => Promise.reject(new ApiError(409, 'Conflit', 'Suppression fermée'))),
    });
    const removing = account.remove();
    useConfirm().answer(true);
    await removing;
    expect(assign).not.toHaveBeenCalled();
    expect(account.closing.value).toBe(false);
    expect(notificationState.items[0]).toMatchObject({ type: 'danger', title: 'Conflit' });
  });
});
