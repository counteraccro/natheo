/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Thèmes du site public et leur choix dans les options système
 */
import { expect, type Page } from '@playwright/test';

export const SITE_THEMES = ['Natheo-Base', 'StormFront', 'Natheo-Horizon'];

/**
 * Choisit le thème du site public, avec un compte administrateur
 */
export const chooseSiteTheme = async (page: Page, theme: string): Promise<void> => {
  await page.goto('/admin/fr/system-options?category=site');
  const field = page.getByRole('combobox', { name: /^Thème du site/ });
  if ((await field.locator('option:checked').innerText()).includes(theme)) return;
  await field.selectOption({ label: theme });
  await expect(page.getByText('Enregistré', { exact: true })).toBeVisible();
};
