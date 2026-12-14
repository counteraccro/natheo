import { describe, expect, it } from 'vitest';
import { dayOf, formatSize, screenMessageParams } from '@/vue/Composables/Admin/Screen/screenFormat';

describe('formats', () => {
  it('écrit le poids dans l’unité adaptée', () => {
    expect(formatSize(512, 'en')).toBe('512 byte');
    expect(formatSize(2048, 'en')).toBe('2 kB');
    expect(formatSize(1.5 * 1024 * 1024, 'en')).toBe('1.5 MB');
  });

  it('écrit le jour local au format AAAA-MM-JJ, décalé au besoin', () => {
    expect(dayOf(new Date(2026, 0, 5, 23, 59))).toBe('2026-01-05');
    expect(dayOf(new Date(2026, 0, 1, 0, 1), -1)).toBe('2025-12-31');
  });
});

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
