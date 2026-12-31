/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Contexte de Natheo-Editor sur le site public, construit avec l'API : modules et opérations ouverts à la session du
 * site, libellés lus à la demande
 */
import { shallowRef } from 'vue';
import { createCan } from '@/vue/Composables/Admin/useCan';
import { createTranslator } from '@/vue/Composables/Admin/useTranslate';
import type { AdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { FrontContext } from '@/vue/Composables/Front/useFrontContext';
import type { AdminModule } from '@/ts/Admin/Api/AdminModule.type';
import type { AdminTranslationCatalogue } from '@/ts/Admin/Api/AdminTranslationCatalogue.type';

/** Domaines des libellés du design system et des messages communs */
const DOMAINS = ['admin_ui', 'admin_app'];

export interface SiteEditorContext {
  context: AdminContext;
  /** Charge les modules visibles et les libellés communs */
  load(): Promise<void>;
}

/**
 * Crée le contexte
 * @param front contexte du site
 */
export function createSiteEditorContext(front: FrontContext): SiteEditorContext {
  const { api, datas, urls } = front;
  const modules = shallowRef<AdminModule[]>([]);
  const translator = createTranslator(datas.locale, {}, async (domain) => {
    const catalogue = await api.get<AdminTranslationCatalogue>('/admin/translations/' + encodeURIComponent(domain));
    return catalogue.messages;
  });
  const menu = {
    modules,
    isModuleVisible: (id: string) => modules.value.some((module) => module.id === id),
    hasOperation: (name: string) => modules.value.some((module) => module.operations.includes(name)),
  };
  // Partie du contexte lue par l'éditeur : ni sidebar, ni écrans, ni notifications sur le site
  const context = {
    api,
    translator,
    t: translator.t,
    menu,
    can: createCan([], menu),
    bootstrap: {
      api: { prefix: urls.api },
      locale: datas.locale,
      locales: datas.locales,
      defaultLocale: datas.edit?.defaultLocale ?? datas.locale,
      site: { theme: null },
      // Sans opération d'envoi ouverte au site, aucune limite de fichier n'est lue
      options: { media: { extensions: [], videoExtensions: [], maxSize: 0, videoMaxSize: 0 } },
    },
  } as unknown as AdminContext;

  return {
    context,
    async load(): Promise<void> {
      const [loaded] = await Promise.all([
        api.getCollection<AdminModule>('/admin/modules'),
        ...DOMAINS.map((domain) => translator.loadDomain(domain)),
      ]);
      modules.value = loaded.members;
    },
  };
}
