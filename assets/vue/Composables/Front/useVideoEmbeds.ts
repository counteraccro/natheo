/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Figures YouTube et Dailymotion des textes : lecteur chargé seulement au clic du visiteur
 */
import { isValidVideoId } from '@/vue/Composables/Global/videoSource';
import type { FrontVideoTranslate } from '@/ts/Front/FrontTranslate.type';

const LINK = '.natheo-video-embed .natheo-video-link';

/** Adresse du lecteur par hébergeur, construite par le code et jamais copiée du texte */
const PLAYERS: Record<string, (id: string) => string> = {
  youtube: (id) => `https://www.youtube-nocookie.com/embed/${id}?autoplay=1`,
  dailymotion: (id) => `https://www.dailymotion.com/embed/video/${id}?autoplay=1`,
};

/**
 * Lecteur d'une figure, null quand son hébergeur ou son identifiant n'est pas reconnu
 * @param figure élément .natheo-video-embed
 */
export function videoFrame(figure: HTMLElement): HTMLIFrameElement | null {
  const provider = figure.dataset.videoProvider ?? '';
  const id = figure.dataset.videoId ?? '';
  // isValidVideoId() vérifie aussi que l'hébergeur est connu, avant de lire PLAYERS
  const player = isValidVideoId(provider, id) ? PLAYERS[provider] : undefined;
  if (player === undefined) {
    return null;
  }

  const frame = figure.ownerDocument.createElement('iframe');
  frame.className = 'natheo-video natheo-video-frame';
  frame.src = player(id);
  frame.title = figure.querySelector('.natheo-video-title')?.textContent ?? '';
  frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
  frame.allowFullscreen = true;
  frame.referrerPolicy = 'strict-origin-when-cross-origin';
  return frame;
}

/**
 * Nom accessible des liens de lecture pas encore nommés
 * @param root
 * @param translate
 */
function labelLinks(root: ParentNode, translate: FrontVideoTranslate): void {
  root.querySelectorAll<HTMLAnchorElement>(`${LINK}:not([aria-label])`).forEach((link) => {
    const title = link.querySelector('.natheo-video-title')?.textContent ?? '';
    const provider = link.querySelector('.natheo-video-provider')?.textContent ?? '';
    // Un seul passage avec une fonction : ni motif `$&` ni paramètre recopié depuis le titre
    const label = translate.play.replace(/\{(title|provider)\}/g, (_, name: string) =>
      name === 'title' ? title : provider,
    );
    link.setAttribute('aria-label', label);
  });
}

/**
 * Écoute les clics sur les figures de tout le document, y compris celles affichées après une navigation
 * @param translate libellés du thème
 * @param root document écouté
 * @returns fonction qui arrête l'écoute
 */
export function useVideoEmbeds(translate: FrontVideoTranslate, root: Document = document): () => void {
  const onClick = (event: MouseEvent): void => {
    // Clic modifié ou autre bouton : le lien s'ouvre chez l'hébergeur
    if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
      return;
    }
    const link = (event.target as Element | null)?.closest?.(LINK);
    const figure = link?.closest<HTMLElement>('.natheo-video-embed');
    const frame = figure ? videoFrame(figure) : null;
    if (!figure || !frame) {
      return;
    }
    event.preventDefault();
    figure.replaceWith(frame);
    frame.focus();
  };

  root.addEventListener('click', onClick);
  labelLinks(root, translate);
  const observer = new MutationObserver(() => labelLinks(root, translate));
  observer.observe(root.body ?? root.documentElement, { childList: true, subtree: true });

  return () => {
    root.removeEventListener('click', onClick);
    observer.disconnect();
  };
}
