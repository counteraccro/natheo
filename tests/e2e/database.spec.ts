/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Parcours de la base de données : colonnes d'une table, sauvegardes (lancement, téléchargement, suppression), joué
 * dans chaque thème du back-office
 */
import { expect, test, type Page } from '@playwright/test';
import { storageState } from './accounts';

const toasts = (page: Page) => page.getByRole('region', { name: 'Notifications' });
const atelier = (): boolean => test.info().project.name === 'natheo_atelier';

/** Sauvegarde déposée par le seed pour le thème joué */
const backupFile = (): string => (atelier() ? 'e2e_atelier.sql' : 'e2e_studio.sql');

test.describe('super administrateur', () => {
  test.use({ storageState: storageState('superAdmin') });

  test('affiche les colonnes d’une table', async ({ page }) => {
    await page.goto('/admin/fr/database_manager');
    await page.getByRole('searchbox', { name: 'Rechercher une table' }).fill('faq_question');
    await page.getByRole(atelier() ? 'link' : 'button', { name: /^faq_question(\s|$)/ }).click();
    await expect(page).toHaveURL(/\?table=faq_question/);
    const columns = page.getByRole('region', { name: 'Colonnes de faq_question' });
    await expect(columns).toContainText('faq_category_id');
    await expect(columns).toContainText('Clé primaire');
  });

  test('lance une sauvegarde, télécharge puis supprime une sauvegarde', async ({ page }) => {
    await page.goto('/admin/fr/database_manager/backups');
    await page.getByRole('button', { name: atelier() ? 'Nouvelle' : 'Nouvelle sauvegarde' }).click();
    const dialog = page.locator('dialog[open]');
    await dialog.getByRole('radio', { name: 'Structure seule' }).click();
    await dialog.getByRole('button', { name: 'Lancer la sauvegarde' }).click();
    await expect(toasts(page)).toContainText('Sauvegarde lancée');

    const file = backupFile();
    if (atelier()) {
      await page.getByRole('link', { name: file }).click();
      await expect(page.getByRole('heading', { level: 1 })).toHaveText(file);
    }
    const download = page.waitForEvent('download');
    await page.getByRole('button', { name: atelier() ? 'Télécharger' : `Télécharger ${file}`, exact: true }).click();
    expect((await download).suggestedFilename()).toBe(file);

    await page.getByRole('button', { name: atelier() ? 'Supprimer' : `Supprimer ${file}`, exact: true }).click();
    const confirm = page.locator('dialog[open]');
    await expect(confirm).toContainText(`Supprimer la sauvegarde ${file} ?`);
    await confirm.getByRole('button', { name: 'Confirmer' }).click();
    await expect(toasts(page)).toContainText(`Sauvegarde ${file} supprimée`);
    await expect(page.getByText(file, { exact: true })).toHaveCount(0);
  });
});
