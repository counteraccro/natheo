import { describe, expect, it, vi, beforeEach } from 'vitest';
import { createAdvancedOptions } from '@/vue/Composables/Admin/AdvancedOption/useAdvancedOptions';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import * as toast from '@/vue/Composables/Global/toast';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';

const STATE = {
  environment: 'dev',
  debug: true,
  environmentEditable: true,
  resetDataAllowed: true,
  resetDatabaseAllowed: true,
  databaseName: 'natheo',
};

function optionsWith(api: Partial<Record<keyof ApiClient, unknown>> = {}, confirmed = true, canAct = true) {
  const deps = {
    api: {
      get: vi.fn().mockResolvedValue(STATE),
      post: vi.fn().mockResolvedValue({ action: 'switch_environment', redirect: null }),
      ...api,
    } as unknown as ApiClient,
    t: (key: string) => key,
    confirm: vi.fn().mockResolvedValue(confirmed),
    canOperation: (operation: string) => canAct || operation !== 'admin_advanced_option_action_post',
    navigate: vi.fn(),
  };
  return { options: createAdvancedOptions(deps), deps };
}

describe('createAdvancedOptions', () => {
  beforeEach(() => {
    vi.spyOn(toast, 'notify').mockImplementation(() => 0);
  });

  it("n'autorise les actions qu'avec leur opération", () => {
    expect(optionsWith().options.canAct).toBe(true);
    expect(optionsWith({}, true, false).options.canAct).toBe(false);
  });

  it("lit l'état de l'installation", async () => {
    const { options, deps } = optionsWith();
    await options.load();
    expect(deps.api.get).toHaveBeenCalledWith('/admin/advanced_options');
    expect(options.state.value?.databaseName).toBe('natheo');
  });

  it.each([
    ['dev avec debug', {}, null, null],
    ['sans debug', { debug: false, resetDataAllowed: false, resetDatabaseAllowed: false }, 'debug', 'debug'],
    ['prod avec debug', { environment: 'prod', resetDataAllowed: false }, 'environment', null],
    ['installation non modifiable', { resetDatabaseAllowed: false }, null, 'installation'],
  ])('donne la raison du blocage des remises à zéro : %s', async (_name, patch, data, database) => {
    const { options } = optionsWith({ get: vi.fn().mockResolvedValue({ ...STATE, ...patch }) });
    expect(options.resetLock('reset_data')).toBe('loading');
    await options.load();
    expect(options.resetLock('reset_data')).toBe(data);
    expect(options.resetLock('reset_database')).toBe(database);
  });

  it("change d'environnement après confirmation puis recharge la page", async () => {
    const { options, deps } = optionsWith();
    await options.load();
    await options.switchEnvironment();
    expect(deps.confirm).toHaveBeenCalledWith(
      expect.objectContaining({ title: 'advanced_options.dialog.switch_to_prod' })
    );
    expect(deps.api.post).toHaveBeenCalledWith('/admin/advanced_option_actions', {
      action: 'switch_environment',
      confirmation: undefined,
    });
    expect(deps.navigate).toHaveBeenCalledWith(null);
  });

  it('ne change rien sans confirmation', async () => {
    const { options, deps } = optionsWith({}, false);
    await options.load();
    await options.switchEnvironment();
    expect(deps.api.post).not.toHaveBeenCalled();
  });

  it('remet à zéro avec le nom saisi et suit la redirection', async () => {
    const post = vi.fn().mockResolvedValue({ action: 'reset_data', redirect: '/fr/login' });
    const { options, deps } = optionsWith({ post });
    await options.load();
    expect(await options.reset('reset_data', 'natheo')).toBeNull();
    expect(post).toHaveBeenCalledWith('/admin/advanced_option_actions', {
      action: 'reset_data',
      confirmation: 'natheo',
    });
    expect(deps.navigate).toHaveBeenCalledWith('/fr/login');
  });

  it('renvoie le refus de la confirmation sans notification', async () => {
    const error = new ApiError(422, 'Invalide', null, {
      violations: [{ propertyPath: 'confirmation', message: 'Le nom ne correspond pas' }],
    });
    const { options, deps } = optionsWith({ post: vi.fn().mockRejectedValue(error) });
    expect(await options.reset('reset_database', 'autre')).toBe('Le nom ne correspond pas');
    expect(options.running.value).toBeNull();
    expect(deps.navigate).not.toHaveBeenCalled();
    expect(toast.notify).not.toHaveBeenCalled();
  });

  it('notifie un environnement qui refuse l’action', async () => {
    const { options } = optionsWith({ post: vi.fn().mockRejectedValue(new ApiError(409, 'Refusé', null)) });
    expect(await options.reset('reset_data', 'natheo')).toBeNull();
    expect(toast.notify).toHaveBeenCalledWith('danger', 'Refusé', undefined);
  });
});
