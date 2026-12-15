/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Parcours du gestionnaire SQL : exécution en lecture seule, enregistrement et suppression d'une requête, joué dans
 * chaque thème du back-office
 */
import { expect, test, type Page } from '@playwright/test';
import { storageState } from './accounts';
import { labelFor } from './themes';

const toasts = (page: Page) => page.getByRole('region', { name: 'Notifications' });
const editor = (page: Page) => page.getByRole('textbox', { name: 'Requête', exact: true });

/** Saisit la requête dans l'éditeur de code, sans valider de proposition */
const typeQuery = async (page: Page, query: string): Promise<void> => {
  await editor(page).click();
  await page.keyboard.type(query);
  await page.keyboard.press('Escape');
};

test.describe('super administrateur', () => {
  test.use({ storageState: storageState('superAdmin') });

  test('exécute une requête libre, l’enregistre puis la supprime', async ({ page }) => {
    const name = labelFor('Tags e2e');
    await page.goto('/admin/fr/sql_manager/new');
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Nouvelle requête');
    await typeQuery(page, 'SELECT id, color FROM tag ORDER BY id');
    await page.getByRole('button', { name: 'Exécuter' }).click();
    const result = page.getByRole('region', { name: 'Lignes du résultat' });
    await expect(result.getByRole('columnheader', { name: 'color' })).toBeVisible();
    await expect(result).toContainText('#1d6fa5');

    await page.getByRole('textbox', { name: 'Nom' }).fill(name);
    await page.getByRole('button', { name: 'Enregistrer' }).click();
    await expect(toasts(page)).toContainText(`Requête « ${name} » enregistrée`);
    await expect(page).toHaveURL(/\/admin\/fr\/sql_manager\/\d+$/);
    await expect(page.getByRole('heading', { level: 1 })).toHaveText(name);

    await page.getByRole('button', { name: 'Supprimer la requête' }).click();
    const dialog = page.locator('dialog[open]');
    await expect(dialog).toContainText(`Supprimer la requête « ${name} » ?`);
    await dialog.getByRole('button', { name: 'Confirmer' }).click();
    await expect(toasts(page)).toContainText(`Requête « ${name} » supprimée`);
    await expect(page).toHaveURL(/\/admin\/fr\/sql_manager$/);
  });

  test('refuse une requête d’écriture sans l’exécuter', async ({ page }) => {
    await page.goto('/admin/fr/sql_manager/new');
    await typeQuery(page, 'DELETE FROM tag');
    await page.getByRole('button', { name: 'Exécuter' }).click();
    await expect(page.getByText("DELETE n'est pas une instruction de lecture", { exact: false })).toBeVisible();
    await expect(page.getByRole('region', { name: 'Lignes du résultat' })).toHaveCount(0);
  });
});
