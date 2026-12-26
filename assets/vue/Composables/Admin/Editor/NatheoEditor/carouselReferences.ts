/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Carrousels cités par les textes de Natheo-Editor : lus une fois, partagés par les éditeurs de l'écran et oubliés au
 * changement d'écran
 */
import { inject, reactive } from 'vue';
import { routerKey, type Router } from 'vue-router';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { ADMIN_CONTEXT } from '@/vue/Composables/Admin/useAdminContext';
import { CAROUSEL_COLLECTION, type CarouselSummary } from '@/vue/Composables/Admin/Carousel/useCarouselChoice';
import type { AdminCarousel } from '@/ts/Admin/Api/AdminCarousel.type';

/** missing : carrousel supprimé ; unavailable : utilisateur sans accès ou lecture en échec */
export type CarouselReference =
  { status: 'loading' | 'missing' | 'unavailable' } | { status: 'found'; carousel: CarouselSummary };

export interface CarouselReferences {
  get(id: number): CarouselReference | undefined;
  /** Lit un carrousel s'il n'est pas déjà connu */
  load(id: number): Promise<void>;
  /** Garde un carrousel déjà lu ailleurs */
  keep(carousel: CarouselSummary): void;
}

const references = reactive(new Map<number, CarouselReference>());
const watched = new WeakSet<Router>();

export function useCarouselReferences(): CarouselReferences {
  const context = inject(ADMIN_CONTEXT, null);
  const router = inject(routerKey, null);
  if (router !== null && !watched.has(router)) {
    watched.add(router);
    router.afterEach((to, from) => {
      if (to.path !== from.path) references.clear();
    });
  }

  return {
    get: (id) => references.get(id),
    async load(id) {
      if (references.has(id)) return;
      if (!context?.can.canOperation('admin_carousel_get')) {
        references.set(id, { status: 'unavailable' });
        return;
      }
      references.set(id, { status: 'loading' });
      try {
        const carousel = await context.api.get<AdminCarousel>(`${CAROUSEL_COLLECTION}/${id}`);
        references.set(id, { status: 'found', carousel });
      } catch (error) {
        const missing = error instanceof ApiError && error.status === 404;
        references.set(id, { status: missing ? 'missing' : 'unavailable' });
      }
    },
    keep: (carousel) => void references.set(carousel.id, { status: 'found', carousel }),
  };
}
