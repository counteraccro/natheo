/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Affichage d'une page du site public dans chacun de ses thèmes
 */
import { expect, test } from '@playwright/test';
import { storageState } from './accounts';
import { chooseSiteTheme, siteThemes } from './siteThemes';

test.use({ storageState: storageState('admin') });

test('un code long ne fait pas déborder la page sur mobile', async ({ page }) => {
  test.skip(test.info().project.name !== 'natheo_studio', 'Le site public ne dépend pas du thème du back-office');
  const desktop = page.viewportSize()!;
  const themes = await siteThemes(page);
  expect(themes.length).toBeGreaterThan(1);
  for (const theme of themes) {
    await page.setViewportSize(desktop);
    await chooseSiteTheme(page, theme);
    await page.setViewportSize({ width: 375, height: 812 });
    await page.goto('/fr/page/code-long-fr');

    const block = page.locator('pre');
    await expect(block).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth), theme).toBe(375);
    expect(await block.evaluate((element) => element.scrollWidth > element.clientWidth), theme).toBe(true);
    for (const inline of [page.locator('p > code'), page.locator('td > code')]) {
      const box = (await inline.boundingBox())!;
      expect(box.x + box.width, theme).toBeLessThanOrEqual(375);
    }
  }
});
