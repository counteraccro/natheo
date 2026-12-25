import { vi } from 'vitest';
import { createAdminContext, type AdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { bootstrap } from '@tests/vue/Composables/Admin/support';
import type { ApiClient, ApiQuery } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminMedia, AdminMediaFolder } from '@/ts/Admin/Api/AdminMedia.type';

/** Média de test */
export function mediaOf(id: number, values: Partial<AdminMedia> = {}): AdminMedia {
  return {
    id,
    name: `media-${id}.png`,
    title: `Média ${id}`,
    alt: null,
    type: 'img',
    mimeType: 'image/png',
    extension: 'png',
    size: 1000,
    width: 100,
    height: 100,
    duration: null,
    url: `/assets/medias/${id}.png`,
    thumbnailUrl: null,
    mediumUrl: null,
    folderPath: [],
    trashed: false,
    trashedAt: null,
    usageCount: 0,
    author: { id: 1, login: 'admin' },
    createdAt: null,
    updatedAt: null,
    permissions: { edit: true, disable: true, delete: true },
    ...values,
  };
}

/** Dossier de test */
export function folderOf(id: number, values: Partial<AdminMediaFolder> = {}): AdminMediaFolder {
  return {
    id,
    name: `Dossier ${id}`,
    folderPath: [],
    trashed: false,
    trashedAt: null,
    mediaCount: 0,
    size: 0,
    folderCount: 0,
    previewUrls: [],
    author: { id: 1, login: 'admin' },
    createdAt: null,
    updatedAt: null,
    permissions: { edit: true, disable: true, delete: true },
    ...values,
  };
}

/** Réponse d'une collection : membres de la page et pagination */
type CollectionAnswer = { members: unknown[]; total?: number; lastPage?: number };

/**
 * Client de l'API simulé : chaque GET de collection est résolu par answer(path, query)
 * @param answer
 */
export function apiStub(answer: (path: string, query: ApiQuery) => CollectionAnswer) {
  const getCollection = vi.fn(async (path: string, query: ApiQuery = {}) => {
    const result = answer(path, query);
    return {
      members: result.members,
      total: result.total ?? result.members.length,
      page: Number(query.page ?? 1),
      lastPage: result.lastPage ?? 1,
    };
  });
  const api = {
    getCollection,
    get: vi.fn(async (path: string): Promise<unknown> =>
      path === '/admin/media_library' ? { mediaCount: 12, size: 3000, trashCount: 2 } : undefined
    ),
    patch: vi.fn(async (_path: string, _body: object): Promise<unknown> => ({ folderPath: [] })),
    post: vi.fn(),
    delete: vi.fn(async (_path: string) => undefined),
    upload: vi.fn(),
    postFile: vi.fn(),
  };
  return { api: api as unknown as ApiClient, mock: api };
}

/**
 * Contexte du back-office pour le sélecteur : médiathèque visible ou non, médias servis par la collection
 * @param visible
 * @param medias
 */
export function pickerContext(visible: boolean, medias: AdminMedia[] = []) {
  const stub = apiStub((path) => (path === '/admin/media_folders' ? { members: [] } : { members: medias }));
  const base = createAdminContext(bootstrap());
  const context = {
    ...base,
    t: (key: string) => key,
    api: stub.api,
    translator: { ...base.translator, loadDomain: async () => undefined },
    menu: { ...base.menu, isModuleVisible: () => visible },
    can: { canOperation: () => true, can: () => true, hasRole: () => true },
  } as AdminContext;
  return { context, mock: stub.mock };
}
