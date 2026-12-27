/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Thèmes du site public, lus et choisis dans les options système avec un compte administrateur
 */
import { expect, type Locator, type Page } from '@playwright/test';

const openField = async (page: Page): Promise<Locator> => {
  await page.goto('/admin/fr/system-options?category=site');
  const field = page.getByRole('combobox', { name: /^Thème du site/ });
  await expect(field).toBeVisible();
  return field;
};

/**
 * Libellés des thèmes proposés, le thème actif en dernier pour le retrouver à la fin d'un parcours
 */
export const siteThemes = async (page: Page): Promise<string[]> => {
  const field = await openField(page);
  const active = await field.locator('option:checked').innerText();
  const labels = await field.locator('option').allInnerTexts();
  return [...labels.filter((label) => label !== active), active];
};

/**
 * Choisit le thème du site public
 */
export const chooseSiteTheme = async (page: Page, theme: string): Promise<void> => {
  const field = await openField(page);
  if ((await field.locator('option:checked').innerText()) === theme) return;
  await field.selectOption({ label: theme });
  await expect(page.getByText('Enregistré', { exact: true })).toBeVisible();
};
