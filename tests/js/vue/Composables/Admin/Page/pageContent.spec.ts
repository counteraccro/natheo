import { describe, expect, it } from 'vitest';
import {
  blocksOutside,
  emptyBlockContent,
  newPageForm,
  slugify,
  toPageForm,
  toPagePayload,
} from '@/vue/Composables/Admin/Page/pageContent';
import { PAGE_RENDERS, pageSlotCount } from '@/vue/Composables/Admin/Page/pageStates';
import type { AdminPageContent } from '@/ts/Admin/Api/AdminPage.type';

const LOCALES = ['fr', 'en', 'es'];
const iri = (collection: string, id: number): string => `/api/v2${collection}/${id}`;

const content: AdminPageContent = {
  category: 'blog',
  render: 'two_block',
  headerImage: '/assets/medias/a.jpg',
  comments: { open: false, rule: 'validate' },
  translations: [
    { locale: 'en', title: 'Hello', slug: 'hello', metas: null },
    {
      locale: 'fr',
      title: 'Bonjour',
      slug: 'bonjour',
      metas: { description: 'Desc', keywords: '', author: 'A', copyright: '' },
    },
  ],
  blocks: [
    { id: 8, slot: 2, type: 'faq', content: { faq: { id: 4, title: 'FAQ', disabled: false } } },
    { id: 7, slot: 1, type: 'text', content: { translations: [{ locale: 'fr', text: '# Titre' }] } },
  ],
  tags: [{ id: 3, label: 'API', color: '#000000', disabled: false }],
  menus: [{ id: 5, name: 'Pied', position: 'footer' }],
};

describe('toPageForm', () => {
  it('donne une traduction par langue du site, dans leur ordre, et trie les blocs', () => {
    const form = toPageForm(content, LOCALES);
    expect(form.translations.map((item) => [item.locale, item.title])).toEqual([
      ['fr', 'Bonjour'],
      ['en', 'Hello'],
      ['es', ''],
    ]);
    expect(form.translations[1].metas).toEqual({ description: '', keywords: '', author: '', copyright: '' });
    expect(form.blocks.map((block) => block.slot)).toEqual([1, 2]);
    expect(form.blocks[0].content).toEqual({
      translations: [
        { locale: 'fr', text: '# Titre' },
        { locale: 'en', text: '' },
        { locale: 'es', text: '' },
      ],
    });
  });

  it('ne partage pas les objets lus', () => {
    const form = toPageForm(content, LOCALES);
    form.tags.push({ id: 9, label: 'X', color: '#ffffff', disabled: false });
    expect(content.tags).toHaveLength(1);
  });

  it('crée une nouvelle page avec un bloc texte et les options des commentaires', () => {
    const form = newPageForm({ locales: LOCALES, openComment: true, commentWaitValidation: false });
    expect(form.comments).toEqual({ open: true, rule: 'validate' });
    expect(form.blocks).toHaveLength(1);
    expect(form.blocks[0]).toMatchObject({ id: null, slot: 1, type: 'text' });
  });
});

describe('toPagePayload', () => {
  it('écrit les ressources liées par leur IRI', () => {
    const payload = toPagePayload(toPageForm(content, LOCALES), iri);
    expect(payload.tags).toEqual(['/api/v2/admin/tags/3']);
    expect(payload.menus).toEqual(['/api/v2/admin/menus/5']);
    expect(payload.blocks).toEqual([
      expect.objectContaining({ id: 7, slot: 1, type: 'text' }),
      { id: 8, slot: 2, type: 'faq', content: { faq: '/api/v2/admin/faqs/4' } },
    ]);
  });

  it('écrit le carrousel d’un bloc par son IRI, null sans choix', () => {
    const carousel = {
      id: 3,
      title: 'Vues',
      disabled: false,
      format: 'multiple' as const,
      imageCount: 5,
      visibleImageCount: 5,
    };
    const block = { id: null, slot: 1, type: 'carousel' as const, content: { carousel } };
    const empty = { ...block, slot: 2, content: emptyBlockContent('carousel', LOCALES) };
    const payload = toPagePayload(toPageForm({ ...content, blocks: [block, empty] }, LOCALES), iri);
    expect(payload.blocks).toEqual([
      { id: null, slot: 1, type: 'carousel', content: { carousel: '/api/v2/admin/carousels/3' } },
      { id: null, slot: 2, type: 'carousel', content: { carousel: null } },
    ]);
  });

  it('envoie null pour une image d’en-tête vide', () => {
    const form = toPageForm({ ...content, headerImage: '' }, LOCALES);
    expect(toPagePayload(form, iri).headerImage).toBeNull();
  });
});

describe('blocksOutside', () => {
  it('liste les blocs placés au-delà de la mise en page choisie', () => {
    const form = toPageForm(content, LOCALES);
    expect(blocksOutside(form, 'one_block').map((block) => block.slot)).toEqual([2]);
    expect(blocksOutside(form, 'two_two_block')).toEqual([]);
  });
});

describe('pageSlotCount', () => {
  it('suit PageRender::getBlockCount()', () => {
    expect(Object.fromEntries(PAGE_RENDERS.map((render) => [render.value, pageSlotCount(render.value)]))).toEqual({
      one_block: 1,
      two_block: 2,
      three_block: 3,
      two_block_bottom: 2,
      three_block_bottom: 3,
      one_two_block: 3,
      two_one_block: 3,
      two_two_block: 4,
    });
  });
});

describe('slugify', () => {
  it('garde les minuscules sans accent, les chiffres et les tirets entre les mots', () => {
    expect(slugify('  Été 2026 : nouveautés !')).toBe('ete-2026-nouveautes');
  });
});
