/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Montage d'un composant du site dans un contexte sans API, et carrousel de test
 */
import { defineComponent, h, type Component } from 'vue';
import { mount } from '@vue/test-utils';
import { createFrontContext } from '@/vue/Composables/Front/useFrontContext';
import type { FrontThemeProps } from '@/ts/Front/FrontProps.type';
import type { CarouselContent, CarouselContentImage } from '@/ts/Front/Api/PageContent.type';

const frontProps = {
  urls: { api: '/api/v2', home: { fr: '/fr/' } },
  datas: { locale: 'fr', slug: null, preview: null, edit: null, user: {}, apiToken: 'jeton', userToken: '' },
  translate: {
    video: {},
    errorApi: {},
    carousel: {
      previous: 'Image précédente',
      next: 'Image suivante',
      previousShort: 'Précédente',
      nextShort: 'Suivante',
      images: 'Images',
      show: 'Afficher l’image {number}',
      enlarge: 'Agrandir l’image {number}',
      enlargeShort: 'Agrandir',
      close: 'Fermer',
      position: '{number} sur {total}',
    },
  },
} as unknown as FrontThemeProps;

/** Monte un composant comme enfant du composant racine d'un thème */
export function mountFront(
  component: Component,
  props: Record<string, unknown>,
  datas: Partial<FrontThemeProps['datas']> = {}
) {
  const Root = defineComponent({
    inheritAttrs: false,
    setup(_, { attrs }) {
      createFrontContext({ ...frontProps, datas: { ...frontProps.datas, ...datas } });
      return () => h(component, attrs);
    },
  });
  return mount(Root, { attrs: props, attachTo: document.body });
}

export function imageOf(id: number, values: Partial<CarouselContentImage> = {}): CarouselContentImage {
  return {
    url: `/medias/${id}.jpg`,
    mediumUrl: `/medium/${id}.webp`,
    thumbnailUrl: `/thumbnails/${id}.webp`,
    width: 3200,
    height: 2000,
    alt: `Texte ${id}`,
    caption: `Légende ${id}`,
    ...values,
  };
}

export function carouselOf(count: number, format: CarouselContent['format'] = 'full_width'): CarouselContent {
  return { id: 1, title: 'Vues', format, images: Array.from({ length: count }, (_, i) => imageOf(i + 1)) };
}

/**
 * Donne une mise en page à la liste défilante, absente du DOM simulé : images de 100 px, largeur visible choisie
 */
export function layoutTrack(track: HTMLElement, visible = 100): void {
  Array.from(track.children).forEach((slide, i) =>
    Object.defineProperty(slide, 'offsetLeft', { configurable: true, value: i * 100 })
  );
  Object.defineProperty(track, 'clientWidth', { configurable: true, value: visible });
  Object.defineProperty(track, 'scrollWidth', { configurable: true, value: track.children.length * 100 });
  track.scrollTo = ((options: ScrollToOptions) => {
    track.scrollLeft = Math.min(options.left ?? 0, track.children.length * 100 - visible);
    track.dispatchEvent(new Event('scroll'));
  }) as typeof track.scrollTo;
  track.dispatchEvent(new Event('scroll'));
}
