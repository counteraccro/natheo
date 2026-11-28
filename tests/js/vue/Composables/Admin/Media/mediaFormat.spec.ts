import { describe, expect, it } from 'vitest';
import {
  folderKey,
  formatDuration,
  formatSize,
  mediaKey,
  mediaRatio,
  missesAlt,
  parseMediaKey,
  pathLabel,
} from '@/vue/Composables/Admin/Media/mediaFormat';

describe('mediaFormat', () => {
  it('écrit le poids dans l’unité adaptée', () => {
    expect(formatSize(512, 'en')).toBe('512 byte');
    expect(formatSize(2048, 'en')).toBe('2 kB');
    expect(formatSize(1.5 * 1024 * 1024, 'en')).toBe('1.5 MB');
  });

  it('écrit la durée en minutes ou en heures, vide sans durée', () => {
    expect(formatDuration(65)).toBe('1:05');
    expect(formatDuration(3729)).toBe('1:02:09');
    expect(formatDuration(null)).toBe('');
  });

  it('garde les proportions bornées, 0,9 pour un document', () => {
    expect(mediaRatio({ type: 'img', width: 1600, height: 900 })).toBeCloseTo(1.778);
    expect(mediaRatio({ type: 'img', width: 4000, height: 100 })).toBe(3);
    expect(mediaRatio({ type: 'file', width: null, height: null })).toBe(0.9);
  });

  it('lit et écrit les clés de sélection', () => {
    expect(folderKey(3)).toBe('f:3');
    expect(mediaKey(4)).toBe('m:4');
    expect(parseMediaKey('f:12')).toEqual({ folder: true, id: 12 });
  });

  it('écrit le chemin d’un dossier, la racine sans dossier', () => {
    expect(
      pathLabel(
        [
          { id: 1, name: 'Photos' },
          { id: 2, name: 'Été' },
        ],
        'Racine'
      )
    ).toBe('Photos / Été');
    expect(pathLabel([], 'Racine')).toBe('Racine');
  });

  it('repère une image sans texte alternatif', () => {
    expect(missesAlt({ type: 'img', alt: ' ' })).toBe(true);
    expect(missesAlt({ type: 'img', alt: 'Plage' })).toBe(false);
    expect(missesAlt({ type: 'file', alt: null })).toBe(false);
  });
});
