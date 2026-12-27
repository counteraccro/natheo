/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Affichage d'une page du site public dans chacun de ses thèmes
 */
import { expect, test } from '@playwright/test';
import { storageState } from './accounts';
import { SITE_THEMES, chooseSiteTheme } from './siteThemes';

test.use({ storageState: storageState('admin') });

test('un code long ne fait pas déborder la page sur mobile', async ({ page }) => {
  test.skip(test.info().project.name !== 'natheo_studio', 'Le site public ne dépend pas du thème du back-office');
  const desktop = page.viewportSize()!;
  for (const theme of SITE_THEMES) {
    await page.setViewportSize(desktop);
    await chooseSiteTheme(page, theme);
    await page.setViewportSize({ width: 375, height: 812 });
    await page.goto('/fr/page/code-long-fr');

    const block = page.locator('pre');
    await expect(block).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth), theme).toBe(375);
    expect(await block.evaluate((element) => element.scrollWidth > element.clientWidth), theme).toBe(true);
    const inline = (await page.locator('p > code').boundingBox())!;
    expect(inline.x + inline.width, theme).toBeLessThanOrEqual(375);
  }
});
