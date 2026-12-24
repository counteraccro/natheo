/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Envoi d'images depuis un carrousel : dossier des carrousels cherché à la racine de la médiathèque ou créé, racine à
 * défaut ; une image déjà présente dans la médiathèque est reprise
 */
import { watch } from 'vue';
import { FOLDER_COLLECTION } from '@/vue/Composables/Admin/Media/useMediaExplorer';
import {
  createMediaUpload,
  type MediaUpload,
  type MediaUploadDeps,
} from '@/vue/Composables/Admin/Media/useMediaUpload';
import type { AdminMedia, AdminMediaFolder } from '@/ts/Admin/Api/AdminMedia.type';

export interface CarouselUploadDeps extends Omit<MediaUploadDeps, 'onUploaded'> {
  /** Nom du dossier des carrousels */
  folderName: string;
  canCreateFolder: boolean;
  /** Appelé pour chaque image à ajouter, avec le rang de son envoi */
  onImage(media: AdminMedia, rank: number): void;
  onFolderCreated(): void;
  /** Appelé quand les images vont à la racine, faute de dossier */
  onFolderMissing(): void;
}

export interface CarouselUpload {
  upload: MediaUpload;
  /** Met des images dans la file, une fois le dossier connu */
  send(images: File[]): Promise<void>;
}

/**
 * Crée l'envoi
 * @param deps
 */
export function createCarouselUpload(deps: CarouselUploadDeps): CarouselUpload {
  const { api, folderName } = deps;
  const upload = createMediaUpload({ ...deps, onUploaded: (media, item) => deps.onImage(media, item.id) });
  let folder: Promise<number | null> | null = null;

  const openFolder = async (): Promise<number | null> => {
    const name = folderName.toLowerCase();
    const { members } = await api.getCollection<AdminMediaFolder>(FOLDER_COLLECTION, {
      search: folderName,
      itemsPerPage: 100,
    });
    const found = members.find((item) => item.folderPath.length === 0 && item.name.toLowerCase() === name);
    if (found) return found.id;
    if (!deps.canCreateFolder) {
      deps.onFolderMissing();
      return null;
    }
    const created = await api.post<AdminMediaFolder>(FOLDER_COLLECTION, { name: folderName });
    deps.onFolderCreated();
    return created.id;
  };

  watch(
    () => upload.items.filter((item) => item.status === 'duplicate' && item.duplicateOf?.trashed === false),
    (duplicates) =>
      duplicates.forEach((item) => {
        const media = item.duplicateOf!;
        upload.dismiss(item);
        deps.onImage(media, item.id);
      })
  );

  return {
    upload,
    async send(images) {
      // Une recherche ratée est refaite à l'envoi suivant
      folder ??= openFolder().catch(() => {
        folder = null;
        deps.onFolderMissing();
        return null;
      });
      upload.add(images, await folder);
    },
  };
}
