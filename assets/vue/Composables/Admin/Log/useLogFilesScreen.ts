/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écran des fichiers de log : liste, fichier ouvert lu dans l'adresse (?file=, le premier fichier listé sinon)
 * et fichier suivant ouvert après une suppression
 */
import { computed, type ComputedRef } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useLogFiles, type LogFiles } from '@/vue/Composables/Admin/Log/useLogFiles';

export interface LogFilesScreen {
  state: LogFiles;
  /** Fichier ouvert, null sans fichier */
  current: ComputedRef<string | null>;
  /** Après une suppression : liste relue, fichier voisin ouvert */
  deleted(id: string): Promise<void>;
}

export function useLogFilesScreen(): LogFilesScreen {
  const route = useRoute();
  const router = useRouter();
  const state = useLogFiles();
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
