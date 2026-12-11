import { describe, expect, it } from 'vitest';
import { isValidVideoId, videoSource } from '@/vue/Composables/Global/videoSource';
import videos from '@tests/fixtures/natheo-editor/videos.json';

describe('videoSource', () => {
  it.each(videos.map((video) => [video.url || '(vide)', video] as const))(
    'reconnaît %s comme VideoSourceParser',
    (_, { url, expected }) => {
      const source = videoSource(url);
      expect(source && { provider: source.provider, id: source.id }).toEqual(expected);
      if (source) expect(source.url).toBe(url);
    }
  );

  it('ignore les espaces autour de l’adresse', () => {
    expect(videoSource('  https://youtu.be/aqz-KE-bpKQ\n')).toEqual({
      provider: 'youtube',
      id: 'aqz-KE-bpKQ',
      url: 'https://youtu.be/aqz-KE-bpKQ',
    });
  });
});

describe('isValidVideoId', () => {
  it('accepte un identifiant de chaque hébergeur', () => {
    expect(isValidVideoId('youtube', 'aqz-KE-bpKQ')).toBe(true);
    expect(isValidVideoId('dailymotion', 'x8abcd1')).toBe(true);
  });

  it('refuse un identifiant mal formé ou un hébergeur inconnu', () => {
    expect(isValidVideoId('youtube', 'aqz-KE-bpKQ"><script>')).toBe(false);
    expect(isValidVideoId('dailymotion', '8abcd1')).toBe(false);
    expect(isValidVideoId('file', 'x8abcd1')).toBe(false);
    expect(isValidVideoId('vimeo', '76979871')).toBe(false);
    expect(isValidVideoId('constructor', 'x')).toBe(false);
  });
});
