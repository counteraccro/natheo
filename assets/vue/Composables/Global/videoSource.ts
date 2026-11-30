/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Reconnaît une vidéo à son adresse : fichier MP4 / WebM, YouTube ou Dailymotion (mêmes règles que VideoSourceParser)
 */
import type { VideoProvider, VideoSource } from '@/ts/Global/Video/VideoSource.type';

const FILE = /^(?:\/(?!\/)|https:\/\/)[^\s?#]+\.(?:mp4|webm)(?:[?#]\S*)?$/i;

const YOUTUBE =
  /^https?:\/\/(?:(?:www|m)\.)?(?:youtube\.com\/(?:watch\?(?:[^#]*&)?v=|shorts\/|embed\/)|youtu\.be\/)([A-Za-z0-9_-]{11})(?:[?&#/]\S*)?$/;

const DAILYMOTION = /^https?:\/\/(?:(?:www|m)\.)?(?:dailymotion\.com\/video\/|dai\.ly\/)(x[A-Za-z0-9]+)(?:[_?#/]\S*)?$/;

/** Nom affiché de chaque hébergeur, comme sur le site */
export const VIDEO_PROVIDERS: Record<Exclude<VideoProvider, 'file'>, string> = {
  youtube: 'YouTube',
  dailymotion: 'Dailymotion',
};

/** Identifiant valable par hébergeur, revérifié avant de construire un lecteur */
const IDS: Record<Exclude<VideoProvider, 'file'>, RegExp> = {
  youtube: /^[A-Za-z0-9_-]{11}$/,
  dailymotion: /^x[A-Za-z0-9]+$/,
};

/**
 * Vidéo désignée par l'adresse, null quand aucune règle ne la reconnaît
 * @param raw adresse écrite dans le texte
 */
export function videoSource(raw: string): VideoSource | null {
  const url = raw.trim();
  if (FILE.test(url)) return { provider: 'file', id: null, url };
  const youtube = YOUTUBE.exec(url);
  if (youtube) return { provider: 'youtube', id: youtube[1] ?? null, url };
  const dailymotion = DAILYMOTION.exec(url);
  if (dailymotion) return { provider: 'dailymotion', id: dailymotion[1] ?? null, url };
  return null;
}

/**
 * Dit si l'identifiant est valable pour l'hébergeur
 * @param provider
 * @param id
 */
export function isValidVideoId(provider: string, id: string): boolean {
  return Object.prototype.hasOwnProperty.call(IDS, provider) && IDS[provider as keyof typeof IDS].test(id);
}
