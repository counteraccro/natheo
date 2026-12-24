/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Envoi d'images depuis un carrousel : dossier des carrousels cherché à la racine de la médiathèque ou créé, racine à
 * défaut ; une image déjà présente dans la médiathèque est reprise
 */
import { watch } from 'vue';
import { FOLDER_COLLECTION } from '@/vue/Composables/Admin/Media/useMediaExplorer';
import { acceptsFile } from '@/vue/Composables/Admin/Media/useMediaPicker';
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
}

export interface CarouselUpload {
  upload: MediaUpload;
  /** Envoie des images ; rend le nombre de fichiers écartés parce que ce ne sont pas des images */
  send(files: File[]): Promise<number>;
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
    if (!deps.canCreateFolder) return null;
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
    async send(files) {
      const images = files.filter((file) => acceptsFile(file, 'img'));
      if (images.length) {
        // Une recherche ratée est refaite à l'envoi suivant
        folder ??= openFolder().catch(() => {
          folder = null;
          return null;
        });
        upload.add(images, await folder);
      }
      return files.length - images.length;
    },
  };
}
