import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import CarouselFormatThumbnail from '@admin/Modules/Carousel/CarouselFormatThumbnail.vue';
import CarouselPreviewCell from '@admin/Modules/Carousel/CarouselPreviewCell.vue';
import carouselModule from '@admin/Modules/Carousel/module';
import { carouselForm } from '@admin/Modules/Carousel/screens';
import { carouselImage } from '@/vue/Composables/Admin/Carousel/carouselImages';
import { mediaOf } from '@tests/vue/Composables/Admin/Media/support';

describe('module Carrousels', () => {
  it('déclare la liste, la création et l’édition', () => {
    expect(carouselModule.id).toBe('carousel');
    expect(carouselModule.routes.map((route) => route.name)).toEqual([
      'carousel_index',
      'carousel_new',
      'carousel_edit',
    ]);
  });

  it('envoie les images par leur IRI', () => {
    const field = carouselForm.sections.flatMap((section) => section.fields).find((item) => item.name === 'images');
    const images = [carouselImage(mediaOf(7), ['fr'])];
    expect(field?.type === 'component' && field.serialize?.({ images }, (path, id) => `${path}/${id}`)).toEqual({
      images: [{ media: '/admin/medias/7', translations: [{ locale: 'fr', caption: '' }] }],
    });
  });
});

describe('CarouselPreviewCell', () => {
  it('montre trois miniatures au plus, une icône sans image', () => {
    const cell = (value: string[]) => mount(CarouselPreviewCell, { props: { row: { id: 1, disabled: false }, value } });
    expect(cell(['a', 'b', 'c', 'd']).findAll('img')).toHaveLength(3);
    const compact = mount(CarouselPreviewCell, {
      props: { row: { id: 1, disabled: false }, value: ['a', 'b'], compact: true },
    });
    expect(compact.findAll('img')).toHaveLength(1);
    expect(cell([]).find('img').exists()).toBe(false);
    expect(cell([]).find('svg').exists()).toBe(true);
  });
});

describe('CarouselFormatThumbnail', () => {
  it('remplit le schéma avec les images disponibles', () => {
    const thumbnail = mount(CarouselFormatThumbnail, { props: { format: 'thumbnails', pictures: ['a', 'b'] } });
    expect(thumbnail.findAll('img').map((img) => img.attributes('src'))).toEqual(['a', 'a', 'b']);
  });
});
