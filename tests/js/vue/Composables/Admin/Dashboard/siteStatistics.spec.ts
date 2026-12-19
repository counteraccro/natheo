import { describe, expect, it } from 'vitest';
import { SITE_STATISTICS, compactNumber } from '@/vue/Composables/Admin/Dashboard/siteStatistics';

describe('siteStatistics', () => {
  it('raccourcit les grands nombres selon la langue', () => {
    expect(compactNumber(25, 'fr')).toBe('25');
    expect(compactNumber(11_412, 'fr')).toBe('11,4 k');
    expect(compactNumber(11_412, 'en')).toBe('11.4K');
  });

  it('lie chaque statistique à une entrée de menu', () => {
    expect(SITE_STATISTICS.pending_comments).toMatchObject({ menuItem: 'comment_moderate', warning: true });
    expect(SITE_STATISTICS.users.menuItem).toBe('user_index');
  });
});
