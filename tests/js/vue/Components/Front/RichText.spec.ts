import { describe, expect, it } from 'vitest';
import { nextTick } from 'vue';
import NatheoBaseText from '@/vue/Components/Front/NatheoBase/Block/BlockText.vue';
import NatheoBaseFaq from '@/vue/Components/Front/NatheoBase/Block/BlockFaq.vue';
import NatheoHorizonText from '@/vue/Components/Front/NatheoHorizon/Block/BlockText.vue';
import NatheoHorizonFaq from '@/vue/Components/Front/NatheoHorizon/Block/BlockFaq.vue';
import StormFrontText from '@/vue/Components/Front/StormFront/Block/BlockText.vue';
import StormFrontFaq from '@/vue/Components/Front/StormFront/Block/BlockFaq.vue';
import { carouselOf, mountFront } from '@tests/vue/Components/Front/support';
import type { CarouselContent } from '@/ts/Front/Api/PageContent.type';

const THEMES = [
  ['NatheoBase', NatheoBaseText, NatheoBaseFaq, 'natheo-base-content'],
  ['NatheoHorizon', NatheoHorizonText, NatheoHorizonFaq, 'nh-prose'],
  ['StormFront', StormFrontText, StormFrontFaq, 'sf-prose'],
] as const;

const marker = (id: number): string => `<div class="natheo-carousel" data-carousel-id="${id}"></div>`;
const carousel = (id: number, title: string): CarouselContent => ({ ...carouselOf(2), id, title });

describe.each(THEMES)('Textes de %s', (_, BlockText, BlockFaq, textClass) => {
  it('place chaque carrousel dans son repère, sans titre de niveau 2 ni image chargée d’avance', async () => {
    const html = `<p>Avant</p>${marker(3)}<p>Entre</p><blockquote>${marker(30)}</blockquote>${marker(3)}`;
    const wrapper = mountFront(BlockText, {
      content: { html, carousels: [carousel(3, 'Vues'), carousel(30, 'Thèmes')] },
    });
    await nextTick();
    const text = document.querySelector(`.${textClass}`)!;
    const sections = [...text.querySelectorAll('[data-carousel-id] > section')];
    expect(sections.map((section) => section.getAttribute('aria-label'))).toEqual(['Vues', 'Thèmes', 'Vues']);
    expect(text.querySelector('h2')).toBeNull();
    expect(sections[0].textContent).toContain('Vues');
    expect(text.querySelectorAll('img[loading="eager"]')).toHaveLength(0);
    wrapper.unmount();
  });

  it('laisse vide un repère sans carrousel et suit le texte remplacé', async () => {
    const wrapper = mountFront(BlockText, { content: { html: marker(9), carousels: [] } });
    await nextTick();
    expect(document.querySelector('[data-carousel-id]')!.childElementCount).toBe(0);

    await wrapper.setProps({
      content: { html: `<p>Suite</p>${marker(3)}`, carousels: [carousel(3, 'Vues')] },
    } as never);
    await nextTick();
    expect(document.querySelectorAll('[data-carousel-id="3"] > section')).toHaveLength(1);

    await wrapper.setProps({ content: { html: '<p>Fin</p>', carousels: [] } } as never);
    await nextTick();
    expect(document.querySelector(`.${textClass}`)!.innerHTML).toBe('<p>Fin</p>');
    expect(document.querySelector('section')).toBeNull();
    wrapper.unmount();
  });

  it('place un carrousel dans la réponse d’une FAQ', async () => {
    const wrapper = mountFront(BlockFaq, {
      content: {
        title: 'FAQ',
        categories: [
          {
            title: 'Contenu',
            questions: [
              { title: 'Une ?', answer: `<p>Oui</p>${marker(3)}` },
              { title: 'Deux ?', answer: '<p>Non</p>' },
            ],
          },
        ],
        carousels: [carousel(3, 'Vues')],
      },
    });
    await nextTick();
    const answers = wrapper.findAll('details');
    expect(answers[0].find(`.${textClass} [data-carousel-id="3"] > section`).exists()).toBe(true);
    expect(answers[1].find('section').exists()).toBe(false);
    wrapper.unmount();
  });
});
