import { describe, expect, it } from 'vitest';
import mediaModule from '@admin/Modules/Media/module';

describe('module Médiathèque', () => {
  it('déclare son écran, le média ouvert restant dans l’adresse', () => {
    expect(mediaModule.id).toBe('media');
    expect(mediaModule.domains).toEqual(['media']);
    expect(mediaModule.routes.map((route) => [route.name, route.path, route.meta?.operation])).toEqual([
      ['media', '/media', 'admin_media_get_collection'],
    ]);
  });
});
