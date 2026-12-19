import { describe, expect, it } from 'vitest';
import {
  nearestImageSize,
  readImageLayout,
  writeImageLayout,
} from '@/vue/Composables/Admin/Editor/NatheoEditor/imageLayout';

describe('imageLayout', () => {
  it('lit une taille et un alignement dans n’importe quel ordre', () => {
    expect(readImageLayout('{.image-medium} suite')).toEqual({ size: 'medium', align: null, raw: '{.image-medium}' });
    expect(readImageLayout('{ .image-right  .image-small }')).toEqual({
      size: 'small',
      align: 'right',
      raw: '{ .image-right  .image-small }',
    });
    expect(readImageLayout('{.image-center}')).toEqual({ size: null, align: 'center', raw: '{.image-center}' });
  });

  it('laisse brut ce qui n’est pas une taille et un alignement', () => {
    expect(readImageLayout('{.image-geante}')).toBeNull();
    expect(readImageLayout('{.image-small .image-large}')).toBeNull();
    expect(readImageLayout('{.image-left .image-right}')).toBeNull();
    expect(readImageLayout('{.image-small #ancre}')).toBeNull();
    expect(readImageLayout(' {.image-small}')).toBeNull();
    expect(readImageLayout('suite')).toBeNull();
  });

  it('écrit la taille puis l’alignement', () => {
    expect(writeImageLayout({ size: 'large', align: 'left' })).toBe('{.image-large .image-left}');
    expect(writeImageLayout({ align: 'center' })).toBe('{.image-center}');
    expect(writeImageLayout({ size: null, align: null })).toBe('');
  });

  it('donne la taille la plus proche d’une largeur', () => {
    expect(nearestImageSize(5)).toBe('small');
    expect(nearestImageSize(40)).toBe('medium');
    expect(nearestImageSize(64)).toBe('large');
    expect(nearestImageSize(90)).toBe('full');
    expect(nearestImageSize(140)).toBe('full');
  });
});
