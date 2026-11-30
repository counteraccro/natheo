import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { useVideoEmbeds, videoFrame } from '@/vue/Composables/Front/useVideoEmbeds';

const translate = { play: 'Lire « {title} » sur {provider}' };

/** Figure telle que la rend VideoRenderer */
function figure(provider: string, id: string, title = 'Présentation', label = 'YouTube'): string {
  return (
    `<figure class="natheo-video natheo-video-embed" data-video-provider="${provider}" data-video-id="${id}">` +
    `<a class="natheo-video-link" href="https://example.org/${id}" target="_blank" rel="noopener">` +
    `<span class="natheo-video-play" aria-hidden="true"></span><span class="natheo-video-title">${title}</span>` +
    `<span class="natheo-video-provider">${label}</span></a></figure>`
  );
}

function click(init: MouseEventInit = {}): MouseEvent {
  const event = new MouseEvent('click', { bubbles: true, cancelable: true, button: 0, ...init });
  document.querySelector('.natheo-video-title')?.dispatchEvent(event);
  return event;
}

describe('useVideoEmbeds', () => {
  let stop: (() => void) | null = null;

  // happy-dom refuse de charger les iframes et l'écrit sur la sortie d'erreur
  beforeEach(() => vi.spyOn(process.stderr, 'write').mockImplementation(() => true));

  afterEach(() => {
    vi.restoreAllMocks();
    stop?.();
    stop = null;
    document.body.innerHTML = '';
  });

  it('remplace la figure YouTube par le lecteur youtube-nocookie au clic', () => {
    document.body.innerHTML = `<p>Avant</p>${figure('youtube', 'dQw4w9WgXcQ')}`;
    stop = useVideoEmbeds(translate);

    const event = click();
    expect(event.defaultPrevented).toBe(true);
    expect(document.querySelector('figure')).toBeNull();
    const frame = document.querySelector('iframe');
    expect(frame?.getAttribute('src')).toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1');
    expect(frame?.title).toBe('Présentation');
    expect(frame?.className).toBe('natheo-video natheo-video-frame');
    expect(document.activeElement).toBe(frame);
  });

  it("construit l'adresse du lecteur Dailymotion", () => {
    document.body.innerHTML = figure('dailymotion', 'x8abcd1', 'Démo', 'Dailymotion');
    stop = useVideoEmbeds(translate);

    click();
    expect(document.querySelector('iframe')?.getAttribute('src')).toBe(
      'https://www.dailymotion.com/embed/video/x8abcd1?autoplay=1'
    );
  });

  it('laisse le lien ouvrir la vidéo chez l’hébergeur pour un clic modifié', () => {
    document.body.innerHTML = figure('youtube', 'dQw4w9WgXcQ');
    stop = useVideoEmbeds(translate);

    expect(click({ ctrlKey: true }).defaultPrevented).toBe(false);
    expect(document.querySelector('iframe')).toBeNull();
  });

  it('ne construit aucun lecteur pour un hébergeur inconnu ou un identifiant invalide', () => {
    for (const [provider, id] of [
      ['vimeo', '123456'],
      ['constructor', 'dQw4w9WgXcQ'],
      ['youtube', 'evil.org/x'],
      ['dailymotion', '"onload'],
    ]) {
      document.body.innerHTML = figure(provider!, id!);
      expect(videoFrame(document.querySelector<HTMLElement>('figure')!)).toBeNull();
    }
  });

  it("n'agit plus une fois arrêté", () => {
    document.body.innerHTML = figure('youtube', 'dQw4w9WgXcQ');
    useVideoEmbeds(translate)();

    expect(click().defaultPrevented).toBe(false);
  });

  it('nomme les liens présents puis ceux ajoutés après une navigation', async () => {
    document.body.innerHTML = figure('youtube', 'dQw4w9WgXcQ');
    stop = useVideoEmbeds(translate);
    expect(document.querySelector('a')?.getAttribute('aria-label')).toBe('Lire « Présentation » sur YouTube');

    document.body.innerHTML = figure('dailymotion', 'x8abcd1', 'Démo', 'Dailymotion');
    await new Promise((resolve) => setTimeout(resolve, 0));
    expect(document.querySelector('a')?.getAttribute('aria-label')).toBe('Lire « Démo » sur Dailymotion');
  });

  it('recopie le titre tel quel, sans motif de remplacement ni paramètre', () => {
    document.body.innerHTML = figure('youtube', 'dQw4w9WgXcQ', "Prix 5$& HT $' {provider}");
    stop = useVideoEmbeds(translate);
    expect(document.querySelector('a')?.getAttribute('aria-label')).toBe(
      "Lire « Prix 5$& HT $' {provider} » sur YouTube",
    );
  });
});
