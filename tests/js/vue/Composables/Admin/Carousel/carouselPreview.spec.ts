import { describe, expect, it } from 'vitest';
import { toCarouselContent } from '@/vue/Composables/Admin/Carousel/carouselPreview';
import { carouselImage } from '@/vue/Composables/Admin/Carousel/carouselImages';
import { mediaOf } from '@tests/vue/Composables/Admin/Media/support';

describe('toCarouselContent', () => {
  it('garde l’ordre et les légendes de la langue, sans les images à la corbeille', () => {
    const [first, second, trashed] = [1, 2, 3].map((id) => carouselImage(mediaOf(id), ['fr', 'en']));
    first.translations[0].caption = 'Accueil';
    trashed.media.trashed = true;
    const carousel = {
      format: 'multiple' as const,
      translations: [{ locale: 'fr', title: 'Vues' }],
      images: [second, trashed, first],
    };

    const content = toCarouselContent(carousel, 'fr');
    expect([content.title, content.format]).toEqual(['Vues', 'multiple']);
    expect(content.images.map((image) => image.url)).toEqual([second.media.url, first.media.url]);
    expect(content.images.map((image) => image.caption)).toEqual([null, 'Accueil']);
    expect(toCarouselContent(carousel, 'en')).toMatchObject({
      title: '',
      images: [{ caption: null }, { caption: null }],
    });
  });
});
