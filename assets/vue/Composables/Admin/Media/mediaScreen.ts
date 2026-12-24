/**
 * @author Gourdon Aymeric
 * @version 1.0
 * État partagé par les parties de l'écran de la médiathèque : explorateur, actions, glisser-déposer, file d'envoi et
 * dialogues à ouvrir
 */
import { inject, provide, type InjectionKey } from 'vue';
import type { MediaExplorer } from '@/vue/Composables/Admin/Media/useMediaExplorer';
import type { MediaActions } from '@/vue/Composables/Admin/Media/useMediaActions';
import type { MediaDrag } from '@/vue/Composables/Admin/Media/useMediaDrag';
import type { MediaUpload } from '@/vue/Composables/Admin/Media/useMediaUpload';
import type { MediaKey } from '@/vue/Composables/Admin/Media/mediaFormat';
import type { AdminMediaFolder } from '@/ts/Admin/Api/AdminMedia.type';

export interface MediaScreen {
  explorer: MediaExplorer;
  actions: MediaActions;
  drag: MediaDrag;
  upload: MediaUpload;
  /** Création d'un dossier dans le dossier ouvert, ou renommage du dossier donné */
  editFolder(folder: AdminMediaFolder | null): void;
  /** Choix du dossier de destination */
  moveTo(keys: MediaKey[]): void;
  /** Fenêtre de choix des fichiers à envoyer dans le dossier ouvert */
  chooseFiles(): void;
  /** Droit de créer (dossier, envoi) dans la médiathèque */
  canCreate: boolean;
}

const MEDIA_SCREEN: InjectionKey<MediaScreen> = Symbol('natheo.media.screen');

export function provideMediaScreen(screen: MediaScreen): void {
  provide(MEDIA_SCREEN, screen);
}

export function useMediaScreen(): MediaScreen {
  const screen = inject(MEDIA_SCREEN);
  if (!screen) throw new Error('useMediaScreen() hors de l’écran de la médiathèque');
  return screen;
}
