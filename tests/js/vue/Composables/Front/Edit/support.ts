/**
 * @author Gourdon Aymeric
 * @version 1.0
 * API simulée d'une page en édition sur le site
 */
import { vi } from 'vitest';
import type { FrontEdit, FrontPreview } from '@/ts/Front/FrontProps.type';

export const EDIT: FrontEdit = {
  page: 4,
  defaultLocale: 'fr',
  textClass: 'nh-prose',
  tokenUrl: '/fr/session-token',
  expiresAt: '2099-01-01T00:00:00+00:00',
};

/** Aperçu d'une page à un bloc de texte */
export function previewOf(title: string, html = '<p>Texte</p>', id = 9): FrontPreview {
  const summary = { '@id': `/api/v2/page_contents/${id}`, id, type: 'text', position: 1 };
  return {
    page: { id: 4, title, render: 'one_block', category: 'page', contents: [summary], seo: [], translations: [] },
    contents: [{ ...summary, content: { html } }],
  } as unknown as FrontPreview;
}

const PAGE = {
  id: 4,
  title: 'Accueil',
  status: 'publish',
  validationStatus: 'none',
  hasDraft: false,
  category: 'page',
  render: 'one_block',
  headerImage: null,
  comments: { open: true, rule: 'validate' },
  translations: [
    { locale: 'fr', title: 'Accueil', slug: 'accueil', metas: null },
    { locale: 'en', title: 'Home', slug: 'home', metas: null },
  ],
  blocks: [
    { id: 9, slot: 1, type: 'text', content: { translations: [{ locale: 'fr', text: '# Bonjour' }] } },
    { id: 10, slot: 2, type: 'faq', content: { faq: null } },
  ],
  tags: [],
  menus: [],
  updatedAt: '2026-12-01T10:00:00+00:00',
  permissions: { edit: true, disable: true, delete: true },
  can: { publish: true, submit: false, validate: true },
};

const MODULES = [{ id: 'media', operations: ['admin_media_get'] }];

/**
 * Remplace fetch ; les réponses données priment, indexées par « MÉTHODE chemin »
 * @param overrides
 */
export function stubEditApi(overrides: Record<string, (body: unknown) => Response> = {}) {
  const json = (data: unknown, status = 200, headers: Record<string, string> = {}): Response =>
    new Response(JSON.stringify(data), {
      status,
      headers: { 'Content-Type': 'application/json', ETag: '"v1"', ...headers },
    });
  const collection = (member: unknown[]): Response => json({ member, totalItems: member.length });
  const handlers: Record<string, (body: unknown) => Response> = {
    'GET /admin/pages/4': () => json(PAGE),
    'GET /admin/modules': () => collection(MODULES),
    'GET /admin/page_revisions': () => collection([]),
    'GET /admin/translations/admin_ui': () => json({ messages: { 'admin_ui.essai': 'Essai' } }),
    'GET /admin/translations/admin_app': () => json({ messages: {} }),
    'GET /admin/page_previews/4': () => json({ id: 4, ...previewOf('Aperçu') }),
    'POST /admin/page_revisions': () => json({ id: 31, createdAt: '2026-12-02T10:00:00+00:00' }, 201),
    'PUT /admin/page_drafts/4': (body) =>
      json({ ...PAGE, ...(body as object), updatedAt: '2026-12-02T10:00:00+00:00' }),
    ...overrides,
  };
  const calls: string[] = [];
  const fetcher = vi.fn(async (input: RequestInfo | URL, init?: RequestInit): Promise<Response> => {
    const url = new URL(String(input), 'http://localhost');
    const path = url.pathname.replace('/api/v2', '');
    const key = `${init?.method ?? 'GET'} ${path}`;
    calls.push(key + url.search);
    const handler = handlers[key];
    return handler ? handler(init?.body ? JSON.parse(String(init.body)) : undefined) : json({}, 404);
  });
  vi.stubGlobal('fetch', fetcher);
  return { calls, json, fetcher };
}
