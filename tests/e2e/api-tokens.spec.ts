/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Parcours du module Tokens d'API dans l'application d'administration, joué dans chaque thème du back-office
 */
import { expect, test, type Page } from '@playwright/test';
import { storageState } from './accounts';
import { currentTheme, labelFor } from './themes';
import { API_TOKEN_LIST } from './themes/theme';

const toasts = (page: Page) => page.getByRole('region', { name: 'Notifications' });
const confirmDialog = (page: Page) => page.locator('dialog[open]');
const row = (page: Page, name: string) => currentTheme().row(page, name, API_TOKEN_LIST);

/**
 * Lit la valeur affichée une fois puis ferme son dialogue
 */
const readSecret = async (page: Page): Promise<string> => {
  const dialog = page.getByRole('dialog', { name: 'Valeur du token' });
  await expect(dialog).toBeVisible();
  const value = (await dialog.locator('code').innerText()).trim();
  await dialog.getByRole('button', { name: "J'ai copié la valeur" }).click();
  await expect(dialog).toHaveCount(0);
  return value;
};

test.describe('administrateur', () => {
  test.use({ storageState: storageState('admin') });

  test('création, valeur affichée une fois puis régénérée', async ({ page }) => {
    const name = labelFor('Intranet e2e');
    await page.goto('/admin/fr/api-tokens/new?scope=public');
    await page.getByRole('textbox', { name: /^Nom/ }).fill(name);
    await page.getByRole('radio', { name: /^Écriture/ }).check();
    await page.getByRole('button', { name: 'Créer', exact: true }).click();
    await expect(toasts(page)).toContainText(`Token ${name} créé.`);
    await expect(page).toHaveURL(/\/admin\/fr\/api-tokens\/\d+/);
    const first = await readSecret(page);
    expect(first.length).toBeGreaterThan(20);

    await page.reload();
    await expect(page.getByRole('dialog', { name: 'Valeur du token' })).toHaveCount(0);

    await page.getByRole('button', { name: 'Régénérer', exact: true }).click();
    await confirmDialog(page).getByRole('button', { name: 'Régénérer' }).click();
    const second = await readSecret(page);
    expect(second).not.toBe(first);

    await currentTheme().openList(page, API_TOKEN_LIST);
    await expect(row(page, name)).toContainText('Écriture');
  });

  test('désactivation puis suppression depuis la liste', async ({ page }) => {
    const name = labelFor('Ancien partenaire e2e');
    await page.goto('/admin/fr/api-tokens/new?scope=public');
    await page.getByRole('textbox', { name: /^Nom/ }).fill(name);
    await page.getByRole('button', { name: 'Créer', exact: true }).click();
    await readSecret(page);

    const theme = currentTheme();
    await theme.openList(page, API_TOKEN_LIST);
    await theme.rowAction(page, name, 'Désactiver', API_TOKEN_LIST);
    await confirmDialog(page).getByRole('button', { name: 'Désactiver' }).click();
    await expect(toasts(page)).toContainText(`Token ${name} désactivé.`);
    await expect(row(page, name)).toContainText('Désactivé');

    await theme.rowAction(page, name, 'Supprimer', API_TOKEN_LIST);
    await confirmDialog(page).getByRole('button', { name: 'Supprimer' }).click();
    await expect(toasts(page)).toContainText(`Token ${name} supprimé.`);
    await expect(row(page, name)).toHaveCount(0);
  });

  test('un token du back-office se crée sans rôle depuis sa liste', async ({ page }) => {
    const name = labelFor('Application mobile e2e');
    await page.goto('/admin/fr/api-tokens?scope=back_office');
    await page.getByRole('main').getByRole('link', { name: 'Nouveau token' }).first().click();
    await expect(page).toHaveURL(/\/api-tokens\/new\?scope=back_office/);
    await expect(page.getByRole('radio', { name: /^Back-office Session/ })).toBeChecked();
    await expect(page.getByRole('radio', { name: /^Lecture/ })).toHaveCount(0);
    await page.getByRole('textbox', { name: /^Nom/ }).fill(name);
    await page.getByRole('button', { name: 'Créer', exact: true }).click();
    await readSecret(page);

    await page.goto('/admin/fr/api-tokens?scope=back_office');
    await expect(page.getByText(name, { exact: true })).toBeVisible();
  });
});
