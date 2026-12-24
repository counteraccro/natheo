import { describe, expect, it } from 'vitest';
import {
  captionCount,
  captionOf,
  carouselImage,
  moveImage,
  serializeImages,
  withCaption,
} from '@/vue/Composables/Admin/Carousel/carouselImages';
import { mediaOf } from '@tests/vue/Composables/Admin/Media/support';

const images = [1, 2, 3].map((id) => carouselImage(mediaOf(id), ['fr', 'en']));
const ids = (list: typeof images): number[] => list.map((image) => image.media.id);

describe('carouselImages', () => {
  it('déplace une image, sans effet hors de la liste', () => {
    expect(ids(moveImage(images, 0, 2))).toEqual([2, 3, 1]);
    expect(ids(moveImage(images, 2, 0))).toEqual([3, 1, 2]);
    expect(moveImage(images, 0, -1)).toBe(images);
    expect(moveImage(images, 2, 3)).toBe(images);
  });

  it('modifie la légende d’une langue et compte les légendes remplies', () => {
    const changed = withCaption(images, 1, 'en', 'Beach');
    expect(captionOf(changed[1], 'en')).toBe('Beach');
    expect(captionOf(changed[1], 'fr')).toBe('');
    expect([captionCount(changed, 'fr'), captionCount(changed, 'en')]).toEqual([0, 1]);
    expect(captionCount(withCaption(images, 0, 'fr', '  '), 'fr')).toBe(0);
  });

  it('envoie les médias par leur IRI et une légende vide à la place de null', () => {
    const image = { ...images[0], translations: [{ locale: 'fr', caption: null }] };
    expect(serializeImages([image], (collection, id) => `/api/v2${collection}/${id}`)).toEqual([
      { media: '/api/v2/admin/medias/1', translations: [{ locale: 'fr', caption: '' }] },
    ]);
  });
});
