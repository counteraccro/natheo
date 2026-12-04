/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Formats et clés de la médiathèque : poids, durée, proportions et clés de sélection des dossiers et des médias
 */
import type { AdminMedia, AdminMediaFolderPathItem } from '@/ts/Admin/Api/AdminMedia.type';

/** Clé d'un élément affiché : f:<id> pour un dossier, m:<id> pour un média */
export type MediaKey = `f:${number}` | `m:${number}`;

export const folderKey = (id: number): MediaKey => `f:${id}`;
export const mediaKey = (id: number): MediaKey => `m:${id}`;

/**
 * Nature et identifiant d'une clé
 * @param key
 */
export function parseMediaKey(key: MediaKey): { folder: boolean; id: number } {
  return { folder: key.startsWith('f:'), id: Number(key.slice(2)) };
}

const UNITS = ['byte', 'kilobyte', 'megabyte', 'gigabyte'] as const;

/**
 * Poids lisible dans la langue de l'interface (12 ko, 1,4 Mo)
 * @param bytes
 * @param locale
 */
export function formatSize(bytes: number, locale: string): string {
  let value = Math.max(0, bytes);
  let unit = 0;
  while (value >= 1024 && unit < UNITS.length - 1) {
    value /= 1024;
    unit++;
  }
  return new Intl.NumberFormat(locale, {
    style: 'unit',
    unit: UNITS[unit],
    unitDisplay: 'short',
    maximumFractionDigits: unit >= 2 ? 1 : 0,
  }).format(value);
}

/**
 * Durée d'une vidéo (1:05, 1:02:09), vide sans durée
 * @param seconds
 */
export function formatDuration(seconds: number | null): string {
  if (seconds === null) return '';
  const total = Math.round(seconds);
  const hours = Math.floor(total / 3600);
  const minutes = Math.floor((total % 3600) / 60);
  const rest = String(total % 60).padStart(2, '0');
  return hours > 0 ? `${hours}:${String(minutes).padStart(2, '0')}:${rest}` : `${minutes}:${rest}`;
}

/**
 * Largeur sur hauteur de la vignette, 0,9 pour un document ou des dimensions inconnues
 * @param media
 */
export function mediaRatio(media: Pick<AdminMedia, 'type' | 'width' | 'height'>): number {
  if (media.type !== 'file' && media.width && media.height) {
    return Math.min(3, Math.max(0.4, media.width / media.height));
  }
  return 0.9;
}

/**
 * Chemin lisible d'un dossier (Photos / Été)
 * @param path dossiers de la racine au dossier
 * @param root libellé de la racine
 */
export function pathLabel(path: AdminMediaFolderPathItem[], root: string): string {
  return path.length ? path.map((folder) => folder.name).join(' / ') : root;
}

/** Image sans texte alternatif dans la langue affichée */
export const missesAlt = (media: Pick<AdminMedia, 'type' | 'alt'>): boolean =>
  media.type === 'img' && !(media.alt ?? '').trim();
