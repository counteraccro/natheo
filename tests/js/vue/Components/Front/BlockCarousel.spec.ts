import { describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import NatheoBase from '@/vue/Components/Front/NatheoBase/Block/BlockCarousel.vue';
import NatheoHorizon from '@/vue/Components/Front/NatheoHorizon/Block/BlockCarousel.vue';
import StormFront from '@/vue/Components/Front/StormFront/Block/BlockCarousel.vue';
import { carouselImageSource } from '@/vue/Composables/Front/useCarousel';
import { carouselOf, imageOf, layoutTrack, mountFront } from '@tests/vue/Components/Front/support';
import type { CarouselContent } from '@/ts/Front/Api/PageContent.type';

const THEMES = [
  ['NatheoBase', NatheoBase],
  ['NatheoHorizon', NatheoHorizon],
  ['StormFront', StormFront],
] as const;

async function mountCarousel(component: (typeof THEMES)[number][1], content: CarouselContent, visible = 100) {
  const wrapper = mountFront(component, { content });
  const track = wrapper.get<HTMLElement>('ul[aria-label="Images"]');
  layoutTrack(track.element, visible);
  await nextTick();
  return { wrapper, track };
}

describe.each(THEMES)('BlockCarousel de %s', (_, component) => {
  it('avance et recule avec les boutons, sans dépasser les bords', async () => {
    const { wrapper, track } = await mountCarousel(component, carouselOf(3));
    const previous = wrapper.get('button[aria-label="Image précédente"]');
    const next = wrapper.get('button[aria-label="Image suivante"]');
    expect(previous.attributes('aria-disabled')).toBe('true');

    await next.trigger('click');
    expect(track.element.scrollLeft).toBe(100);
    expect(wrapper.get('[aria-live]').text()).toBe('2 sur 3');
    await next.trigger('click');
    expect(next.attributes('aria-disabled')).toBe('true');
    await next.trigger('click');
    expect(track.element.scrollLeft).toBe(200);
    await previous.trigger('click');
    expect(wrapper.get('[aria-live]').text()).toBe('2 sur 3');
  });

  it('se parcourt au clavier et laisse les raccourcis du navigateur', async () => {
    const { track } = await mountCarousel(component, carouselOf(4));
    await track.trigger('keydown', { key: 'End' });
    expect(track.element.scrollLeft).toBe(300);
    await track.trigger('keydown', { key: 'ArrowLeft' });
    expect(track.element.scrollLeft).toBe(200);
    await track.trigger('keydown', { key: 'Home' });
    expect(track.element.scrollLeft).toBe(0);
    const shortcut = new KeyboardEvent('keydown', { key: 'ArrowRight', altKey: true, cancelable: true });
    track.element.dispatchEvent(shortcut);
    expect([shortcut.defaultPrevented, track.element.scrollLeft]).toEqual([false, 0]);
  });

  it('affiche une image par sa vignette', async () => {
    const { wrapper, track } = await mountCarousel(component, carouselOf(4, 'thumbnails'));
    const thumbnails = wrapper.findAll('button[aria-current]');
    expect(thumbnails).toHaveLength(4);
    await thumbnails[2].trigger('click');
    expect(track.element.scrollLeft).toBe(200);
    expect(wrapper.findAll('button[aria-current="true"]')).toHaveLength(1);
  });

  it.skipIf(component === NatheoBase)('garde la vignette de l’image courante visible', async () => {
    const { wrapper } = await mountCarousel(component, carouselOf(4, 'thumbnails'));
    const next = wrapper.get('button[aria-label="Image suivante"]');
    const list = wrapper.findAll('button[aria-current]')[0].element.closest('ul, ol')!;
    const box = (left: number, top: number) => new DOMRect(left, top, 50, 50);
    list.getBoundingClientRect = () => box(0, 0);
    list.children[1].getBoundingClientRect = () => box(30, 20);
    list.scrollBy = vi.fn() as unknown as typeof list.scrollBy;
    await next.trigger('click');
    expect(list.scrollBy).toHaveBeenCalledWith({ left: 30, top: 20 });
  });

  it('n’a ni bouton ni vignette pour une seule image, ni bouton quand toutes sont visibles', async () => {
    const single = await mountCarousel(component, carouselOf(1, 'thumbnails'));
    expect(single.wrapper.findAll('button')).toHaveLength(0);
    expect(single.track.attributes('tabindex')).toBeUndefined();
    const row = await mountCarousel(component, carouselOf(3, 'multiple'), 300);
    expect(row.wrapper.findAll('button[aria-label]')).toHaveLength(0);
  });

  it('agrandit une image du format à plusieurs images, parcourue au clavier puis fermée', async () => {
    const { wrapper, track } = await mountCarousel(component, carouselOf(3, 'multiple'));
    const dialog = wrapper.get<HTMLDialogElement>('dialog');
    const buttons = track.findAll('button');
    expect(buttons.map((button) => button.get('.sr-only').text())).toContain('Agrandir l’image 2');

    await buttons[1].trigger('click');
    expect(dialog.element.open).toBe(true);
    expect(dialog.get('img').attributes()).toMatchObject({ src: '/medium/2.webp', alt: 'Texte 2' });
    expect(dialog.text()).toContain('Légende 2');
    expect(document.documentElement.style.overflow).toBe('hidden');

    await dialog.trigger('keydown', { key: 'ArrowRight' });
    expect(dialog.get('img').attributes('alt')).toBe('Texte 3');
    await dialog.trigger('keydown', { key: 'ArrowRight' });
    expect(dialog.text()).toContain('3 sur 3');
    expect(dialog.get('button[aria-label="Image suivante"]').attributes('aria-disabled')).toBe('true');

    dialog.element.close();
    await nextTick();
    expect(dialog.find('img').exists()).toBe(false);
    expect(document.documentElement.style.overflow).toBe('');
  });

  it('ne propose pas d’agrandir une image déjà affichée en grand', async () => {
    const { wrapper } = await mountCarousel(component, carouselOf(3));
    expect(wrapper.find('dialog').exists()).toBe(false);
  });

  it('écrit les textes et charge la première image tout de suite', async () => {
    const content = { ...carouselOf(1), images: [imageOf(1), imageOf(2, { caption: null, alt: '' })] };
    const { wrapper, track } = await mountCarousel(component, content);
    expect(wrapper.get('h2').text()).toBe('Vues');
    const images = track.findAll('img');
    expect(images.map((image) => [image.attributes('alt'), image.attributes('loading')])).toEqual([
      ['Texte 1', 'eager'],
      ['', 'lazy'],
    ]);
    expect(track.findAll('figcaption').map((caption) => caption.text())).toEqual(['Légende 1']);
  });
});

describe('carouselImageSource', () => {
  it('propose la miniature et la taille intermédiaire avec leur largeur', () => {
    expect(carouselImageSource(imageOf(1), 'full_width')).toMatchObject({
      src: '/medium/1.webp',
      srcset: '/thumbnails/1.webp 480w, /medium/1.webp 1600w',
    });
    expect(carouselImageSource(imageOf(1, { width: 1000, height: 2000 }), 'multiple').srcset).toBe(
      '/thumbnails/1.webp 240w, /medium/1.webp 800w'
    );
  });

  it('prend l’original sans taille intermédiaire, seul s’il est petit ou de dimensions inconnues', () => {
    const light = imageOf(1, { mediumUrl: null, width: 1200, height: 800 });
    expect(carouselImageSource(light, 'multiple').srcset).toBe('/thumbnails/1.webp 480w, /medias/1.jpg 1200w');
    const small = imageOf(1, { mediumUrl: null, width: 300, height: 200 });
    expect(carouselImageSource(small, 'multiple')).toEqual({ src: '/medias/1.jpg' });
    const unknown = imageOf(1, { mediumUrl: null, width: null, height: null });
    expect(carouselImageSource(unknown, 'multiple')).toEqual({ src: '/medias/1.jpg' });
  });
});
