import { describe, expect, it, vi, beforeEach } from 'vitest';
import { notifyApiError, toApiError } from '@/vue/Composables/Global/Api/notifyApiError';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import * as toast from '@/vue/Composables/Global/toast';

describe('notifyApiError', () => {
  beforeEach(() => {
    vi.spyOn(toast, 'notify').mockImplementation(() => 0);
  });

  it("garde l'erreur de l'API et notifie son titre et son détail", () => {
    const error = new ApiError(404, 'Introuvable', 'Aucune sauvegarde');
    expect(notifyApiError(error)).toBe(error);
    expect(toast.notify).toHaveBeenCalledWith('danger', 'Introuvable', 'Aucune sauvegarde');
  });

  it('lit toute autre exception comme une erreur réseau', () => {
    const error = toApiError(new TypeError('Failed to fetch'));
    expect(error.status).toBe(0);
    expect(error.title).toBe('Failed to fetch');
  });
});
