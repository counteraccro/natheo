/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Vue de la vidéo de Natheo-Editor : lecteur ou figure comme sur le site, sans requête chez l'hébergeur, légende avec
 * le titre et la source
 */
import type { NodeViewRenderer } from '@tiptap/core';
import type { Node as ProseMirrorNode } from '@tiptap/pm/model';
import { videoSource } from '@/vue/Composables/Global/videoSource';
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import type { NatheoEditorTranslate } from '@/ts/Admin/Editor/NatheoEditor/NatheoEditor.type';
import type { VideoSource } from '@/ts/Global/Video/VideoSource.type';

/** Nom affiché de chaque hébergeur, comme sur le site */
export const VIDEO_PROVIDERS: Record<'youtube' | 'dailymotion', string> = {
  youtube: 'YouTube',
  dailymotion: 'Dailymotion',
};

/**
 * Titre lu dans le Markdown, sans les barres obliques d'échappement
 * @param raw texte entre crochets
 */
export function videoTitleText(raw: string): string {
  return raw.replace(/\\([!-/:-@[-`{-~])/g, '$1');
}

/**
 * Titre écrit entre crochets, crochets et barres obliques échappés
 * @param title
 */
export function videoTitleMarkdown(title: string): string {
  return title.replace(/([\\[\]])/g, '\\$1');
}

/**
 * Source montrée dans la légende : médiathèque pour un fichier du site, fichier vidéo pour une autre adresse
 * @param source
 * @param translate
 */
export function videoOrigin(source: VideoSource, translate?: NatheoEditorTranslate): string {
  if (source.provider !== 'file') return VIDEO_PROVIDERS[source.provider];
  const key = source.url.startsWith('/')
    ? t('admin_ui.natheo_editor.video.source_media')
    : t('admin_ui.natheo_editor.video.source_file');
  return translate ? translate(key) : key;
}

/**
 * Élément HTML avec sa classe et son texte
 * @param tag
 * @param className
 * @param text
 */
function element<K extends keyof HTMLElementTagNameMap>(
  tag: K,
  className: string,
  text?: string
): HTMLElementTagNameMap[K] {
  const created = document.createElement(tag);
  created.className = className;
  if (text !== undefined) created.textContent = text;
  return created;
}

/**
 * Lecteur d'un fichier ou figure d'un hébergeur, mêmes classes que le rendu du serveur
 * @param source
 * @param title
 */
function player(source: VideoSource, title: string): HTMLElement {
  if (source.provider === 'file') {
    const video = element('video', 'natheo-video');
    video.controls = true;
    video.preload = 'metadata';
    video.src = source.url;
    video.setAttribute('aria-label', title);
    return video;
  }
  const figure = element('span', 'natheo-video natheo-video-embed');
  figure.dataset.videoProvider = source.provider;
  figure.dataset.videoId = source.id ?? '';
  const link = element('a', 'natheo-video-link');
  link.href = source.url;
  link.tabIndex = -1;
  const play = element('span', 'natheo-video-play');
  play.setAttribute('aria-hidden', 'true');
  link.append(
    play,
    element('span', 'natheo-video-title', title),
    element('span', 'natheo-video-provider', VIDEO_PROVIDERS[source.provider])
  );
  figure.append(link);
  return figure;
}

/**
 * Vue de la vidéo ; les contrôles du lecteur restent utilisables, le reste sélectionne la vidéo
 * @param translate traducteur de la légende, absent hors de la vue (tests sans affichage)
 */
export function videoNodeView(translate?: NatheoEditorTranslate): NodeViewRenderer {
  return ({ node: initial }) => {
    let node: ProseMirrorNode = initial;
    const dom = element('span', 'natheo-editor-video');
    dom.contentEditable = 'false';
    let current: HTMLElement | null = null;
    const caption = element('span', 'natheo-editor-video-caption');
    const name = element('b', '');
    const origin = element('span', '');
    caption.append(name, origin);
    dom.append(caption);

    const render = (): void => {
      const src = String(node.attrs.src ?? '');
      const title = videoTitleText(String(node.attrs.title ?? ''));
      const source = videoSource(src);
      current?.remove();
      current = source ? player(source, title) : null;
      if (current) dom.prepend(current);
      name.textContent = title;
      origin.textContent = source ? videoOrigin(source, translate) : '';
    };
    render();

    // Le lien de la figure n'ouvre pas l'hébergeur depuis l'éditeur
    dom.addEventListener('click', (event) => {
      if ((event.target as Element).closest('a')) event.preventDefault();
    });

    return {
      dom,
      update: (updated) => {
        if (updated.type !== node.type) return false;
        const changed = updated.attrs.src !== node.attrs.src || updated.attrs.title !== node.attrs.title;
        node = updated;
        if (changed) render();
        return true;
      },
      stopEvent: (event) => event.target instanceof HTMLVideoElement,
      ignoreMutation: () => true,
    };
  };
}
