/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Écran des fichiers de log : liste, fichier ouvert lu dans l'adresse (?file=, le premier fichier listé sinon)
 * et fichier suivant ouvert après une suppression
 */
import { computed, type ComputedRef } from 'vue';
import { useRoute, useRouter, type RouteLocationNormalizedLoaded, type Router } from 'vue-router';
import { useLogFiles, type LogFiles } from '@/vue/Composables/Admin/Log/useLogFiles';

export interface LogFilesScreen {
  state: LogFiles;
  /** Fichier ouvert, null sans fichier */
  current: ComputedRef<string | null>;
  /** Après une suppression : liste relue, fichier voisin ouvert */
  deleted(id: string): Promise<void>;
}

/**
 * Crée l'état de l'écran
 * @param state liste des fichiers
 * @param route adresse courante
 * @param router
 */
export function createLogFilesScreen(
  state: LogFiles,
  route: Pick<RouteLocationNormalizedLoaded, 'query'>,
  router: Pick<Router, 'replace'>
): LogFilesScreen {
  const current = computed(() =>
    typeof route.query.file === 'string' && route.query.file !== ''
      ? route.query.file
      : (state.visible.value[0]?.id ?? null)
  );

  return {
    state,
    current,
    async deleted(id: string): Promise<void> {
      const list = state.visible.value;
      const index = list.findIndex((file) => file.id === id);
      const next = list[index + 1] ?? list[index - 1] ?? null;
      await state.load();
      await router.replace({ query: { ...route.query, file: next?.id ?? undefined } });
    },
  };
}

/**
 * Écran des fichiers de log, liste chargée à l'appel
 */
export function useLogFilesScreen(): LogFilesScreen {
  return createLogFilesScreen(useLogFiles(), useRoute(), useRouter());
}
