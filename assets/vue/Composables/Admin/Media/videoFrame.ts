/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Dimensions, durée et image de couverture d'une vidéo, lues par le navigateur (le serveur ne décode pas les vidéos)
 */

/** Plus grand côté de la couverture tirée de la vidéo */
const COVER_MAX_WIDTH = 1280;
/** Délai au-delà duquel la vidéo est envoyée sans ses métadonnées */
const READ_TIMEOUT = 15_000;

export interface VideoMetadata {
  width: number | null;
  height: number | null;
  /** Secondes */
  duration: number | null;
  cover: Blob | null;
}

/**
 * Image affichée par la vidéo, en WebP
 * @param video
 */
export function videoFrame(video: HTMLVideoElement): Promise<Blob | null> {
  if (!video.videoWidth || !video.videoHeight) return Promise.resolve(null);
  const canvas = document.createElement('canvas');
  canvas.width = Math.min(COVER_MAX_WIDTH, video.videoWidth);
  canvas.height = Math.round((canvas.width * video.videoHeight) / video.videoWidth);
  const context = canvas.getContext('2d');
  if (!context) return Promise.resolve(null);
  context.drawImage(video, 0, 0, canvas.width, canvas.height);
  return new Promise((resolve) => canvas.toBlob((blob) => resolve(blob), 'image/webp', 0.85));
}

/**
 * Lit la vidéo d'un fichier et en tire une couverture vers la première seconde
 * @param file
 */
export function readVideo(file: File): Promise<VideoMetadata> {
  const empty: VideoMetadata = { width: null, height: null, duration: null, cover: null };
  return new Promise((resolve) => {
    const url = URL.createObjectURL(file);
    const video = document.createElement('video');
    let metadata = empty;
    const done = (result: VideoMetadata): void => {
      window.clearTimeout(timer);
      video.removeAttribute('src');
      video.load();
      URL.revokeObjectURL(url);
      resolve(result);
    };
    const timer = window.setTimeout(() => done(metadata), READ_TIMEOUT);
    video.muted = true;
    video.preload = 'auto';
    video.onloadedmetadata = () => {
      const duration = Number.isFinite(video.duration) ? Math.round(video.duration) : null;
      metadata = { width: video.videoWidth || null, height: video.videoHeight || null, duration, cover: null };
      video.currentTime = Math.min(1, (video.duration || 0) / 2);
    };
    video.onseeked = () => {
      void videoFrame(video).then((cover) => done({ ...metadata, cover }));
    };
    video.onerror = () => done(metadata);
    video.src = url;
  });
}
