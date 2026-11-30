/**
 * @author Gourdon Aymeric
 * @version 1.1
 * État du sélecteur de médias : dossier ouvert ou recherche, médias d'un type, « Afficher plus », envoi dans le
 * dossier ouvert et média choisi
 */
import { computed, ref, shallowRef, watch, type ComputedRef, type Ref, type ShallowRef } from 'vue';
import { FOLDER_COLLECTION, MEDIA_COLLECTION } from '@/vue/Composables/Admin/Media/useMediaExplorer';
import {
  createMediaUpload,
  type MediaUpload,
  type MediaUploadDeps,
} from '@/vue/Composables/Admin/Media/useMediaUpload';
import type { AdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminMedia, AdminMediaFolder, AdminMediaFolderPathItem } from '@/ts/Admin/Api/AdminMedia.type';

/** Médias proposés : images pour une image du texte, documents pour un lien, vidéos pour une vidéo */
export type MediaPickerType = 'img' | 'file' | 'video';

/** Médias lus par page */
export const PICKER_PAGE_SIZE = 24;

/** Média rendu par le sélecteur */
export interface MediaPickerChoice {
  id: number;
  url: string;
  /** Titre dans la langue du texte */
  title: string;
  /** Texte alternatif dans la langue du texte, vide sans valeur */
  alt: string;
  name: string;
  type: AdminMedia['type'];
  thumbnailUrl: string | null;
  width: number | null;
  height: number | null;
  /** Durée d'une vidéo en secondes */
  duration: number | null;
}

export interface MediaPickerDeps {
  api: ApiClient;
  type: MediaPickerType;
  /** Langue du texte, celle du titre et du texte alternatif */
  locale: string;
  /** Envoi dans le dossier ouvert ; absent sans le droit d'ajouter */
  upload?: Omit<MediaUploadDeps, 'api' | 'onUploaded'>;
}

export interface MediaPicker {
  /** Chemin du dossier ouvert, vide à la racine */
  path: Ref<AdminMediaFolderPathItem[]>;
  search: Ref<string>;
  folders: ShallowRef<AdminMediaFolder[]>;
  medias: ShallowRef<AdminMedia[]>;
  total: Ref<number>;
  hasMore: ComputedRef<boolean>;
  loading: Ref<boolean>;
  chosen: ShallowRef<AdminMedia | null>;
  upload: MediaUpload | null;
  load(): Promise<void>;
  loadMore(): Promise<void>;
  /** Ouvre un dossier (null : racine) et quitte la recherche */
  openFolder(folder: AdminMediaFolderPathItem | null): void;
  choose(media: AdminMedia | null): void;
  /** Envoie des fichiers dans le dossier ouvert ; ceux d'un autre type sont ignorés */
  addFiles(files: File[]): void;
}

/**
 * Sélecteur proposé : module Médiathèque visible et liste des médias permise
 * @param context
 */
export function canPickMedia(context: AdminContext | null): boolean {
  return (
    context !== null && context.menu.isModuleVisible('media') && context.can.canOperation('admin_media_get_collection')
  );
}

/**
 * Média choisi tel que l'éditeur le reçoit
 * @param media
 */
export function pickerChoice(media: AdminMedia): MediaPickerChoice {
  return {
    id: media.id,
    url: media.url ?? '',
    title: media.title,
    alt: media.alt ?? '',
    name: media.name,
    type: media.type,
    thumbnailUrl: media.thumbnailUrl,
    width: media.width,
    height: media.height,
    duration: media.duration,
  };
}

/**
 * Fichier du type proposé, d'après son type MIME
 * @param file
 * @param type
 */
export function acceptsFile(file: File, type: MediaPickerType): boolean {
  const image = file.type.startsWith('image/');
  const video = file.type.startsWith('video/');
  if (type === 'img') return image;
  return type === 'video' ? video : !image && !video;
}

/**
 * Crée l'état du sélecteur
 * @param deps
 */
export function createMediaPicker(deps: MediaPickerDeps): MediaPicker {
  const { api } = deps;
  const path = ref<AdminMediaFolderPathItem[]>([]);
  const search = ref('');
  const folders = shallowRef<AdminMediaFolder[]>([]);
  const medias = shallowRef<AdminMedia[]>([]);
  const total = ref(0);
  const page = ref(1);
  const lastPage = ref(1);
  const loading = ref(false);
  const chosen = shallowRef<AdminMedia | null>(null);
  // Une réponse arrivée après une navigation plus récente est ignorée
  let sequence = 0;

  const folderId = (): number | undefined => path.value[path.value.length - 1]?.id;
  const mediaQuery = () => ({
    type: deps.type,
    locale: deps.locale,
    search: search.value.trim() || undefined,
    folder: search.value.trim() ? undefined : folderId(),
    'order[createdAt]': 'desc',
    itemsPerPage: PICKER_PAGE_SIZE,
  });

  const load = async (): Promise<void> => {
    const ticket = ++sequence;
    loading.value = true;
    try {
      const searching = search.value.trim() !== '';
      const [folderPage, mediaPage] = await Promise.all([
        searching
          ? Promise.resolve(null)
          : api.getCollection<AdminMediaFolder>(FOLDER_COLLECTION, {
              parent: folderId(),
              'order[name]': 'asc',
              itemsPerPage: 100,
            }),
        api.getCollection<AdminMedia>(MEDIA_COLLECTION, { ...mediaQuery(), page: 1 }),
      ]);
      if (ticket !== sequence) return;
      folders.value = folderPage?.members ?? [];
      medias.value = mediaPage.members;
      total.value = mediaPage.total;
      page.value = 1;
      lastPage.value = mediaPage.lastPage;
    } finally {
      if (ticket === sequence) loading.value = false;
    }
  };

  const loadMore = async (): Promise<void> => {
    if (page.value >= lastPage.value) return;
    const ticket = sequence;
    const next = await api.getCollection<AdminMedia>(MEDIA_COLLECTION, { ...mediaQuery(), page: page.value + 1 });
    if (ticket !== sequence) return;
    const known = new Set(medias.value.map((media) => media.id));
    medias.value = [...medias.value, ...next.members.filter((media) => !known.has(media.id))];
    page.value = next.page;
    lastPage.value = next.lastPage;
  };

  const openFolder = (folder: AdminMediaFolderPathItem | null): void => {
    if (folder === null) path.value = [];
    else {
      const index = path.value.findIndex((item) => item.id === folder.id);
      path.value = index >= 0 ? path.value.slice(0, index + 1) : [...path.value, { id: folder.id, name: folder.name }];
    }
    search.value = '';
  };

  const upload = deps.upload
    ? createMediaUpload({
        ...deps.upload,
        api,
        onUploaded(media) {
          chosen.value = media;
          void load();
        },
      })
    : null;

  // Fichier déjà présent : le média existant est choisi à la place d'un doublon
  if (upload) {
    watch(
      () => upload.items.filter((item) => item.status === 'duplicate' && item.duplicateOf?.trashed === false),
      (duplicates) => {
        for (const item of duplicates) {
          const id = item.duplicateOf!.id;
          upload.dismiss(item);
          // Relu dans la langue du texte, pour son texte alternatif
          void api
            .get<AdminMedia>(`${MEDIA_COLLECTION}/${id}`, { locale: deps.locale })
            .then((media) => (chosen.value = media));
        }
      }
    );
  }

  watch([path, search], () => void load());

  return {
    path,
    search,
    folders,
    medias,
    total,
    hasMore: computed(() => page.value < lastPage.value),
    loading,
    chosen,
    upload,
    load,
    loadMore,
    openFolder,
    choose: (media) => (chosen.value = media),
    addFiles(files) {
      if (!upload) return;
      const accepted = files.filter((file) => acceptsFile(file, deps.type));
      if (accepted.length) upload.add(accepted, folderId() ?? null);
    },
  };
}
