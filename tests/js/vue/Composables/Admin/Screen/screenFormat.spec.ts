import { describe, expect, it } from 'vitest';
import { screenMessageParams } from '@/vue/Composables/Admin/Screen/screenFormat';

describe('screenMessageParams', () => {
  it('garde les options de valeur simple, en texte, null écrit none', () => {
    expect(
      screenMessageParams({
        userDeletion: null,
        notifications: true,
        itemsPerPage: 20,
        media: { maxSize: 1 },
      })
    ).toEqual({ userDeletion: 'none', notifications: 'true', itemsPerPage: '20' });
    expect(screenMessageParams({ userDeletion: 'anonymize' })).toEqual({ userDeletion: 'anonymize' });
  });
});
