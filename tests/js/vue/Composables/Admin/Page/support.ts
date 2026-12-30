/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Page de la collection du module Pages pour les tests
 */
import type { AdminPage } from '@/ts/Admin/Api/AdminPage.type';

/** Page publiée sans menu ni brouillon, titrée « P<id> », valeurs remplaçables */
export function adminPage(id: number, values: Partial<AdminPage> = {}): AdminPage {
  return {
    id,
    title: `P${id}`,
    status: 'publish',
    disabled: false,
    validationStatus: 'none',
    category: 'page',
    translations: [{ locale: 'fr', title: `P${id}`, slug: `p${id}` }],
    menus: [],
    landingPage: false,
    hasDraft: false,
    tags: [],
    author: null,
    readCount: 0,
    commentCount: 0,
    validation: null,
    createdAt: null,
    updatedAt: null,
    permissions: { edit: true, disable: true, delete: true },
    menuLock: null,
    ...values,
  };
}
