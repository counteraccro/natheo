/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Parcours des options avancées : état de l'environnement et confirmation d'une remise à zéro par le nom de la base,
 * annulée avant l'envoi, joué dans chaque thème du back-office
 */
import { expect, test } from '@playwright/test';
import { storageState } from './accounts';

test.describe('super administrateur', () => {
  test.use({ storageState: storageState('superAdmin') });

  test('demande le nom de la base avant une remise à zéro', async ({ page }) => {
    await page.goto('/admin/fr/advanced_options');
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Options avancées');
    await expect(page.getByRole('heading', { name: 'Environnement' })).toBeVisible();

    await page.getByRole('button', { name: 'Effacer la base' }).click();
    const dialog = page.locator('dialog[open]');
    await expect(dialog).toContainText('Repartir de zéro');
    const field = dialog.getByRole('textbox', { name: /^Pour confirmer, saisissez le nom de la base/ });
    const label = (await dialog.locator('label').filter({ hasText: 'Pour confirmer' }).textContent()) ?? '';
    const name = label.split(':').pop()?.trim() ?? '';
    expect(name).toMatch(/_test$/);

    const submit = dialog.getByRole('button', { name: 'Effacer la base' });
    await field.fill('autre_base');
    await expect(submit).toBeDisabled();
    await field.fill(name);
    await expect(submit).toBeEnabled();
    await dialog.getByRole('button', { name: 'Annuler' }).click();
    await expect(dialog).toHaveCount(0);
  });

  test("verrouille la réinstallation des données quand l'environnement la refuse", async ({ page }) => {
    await page.route('**/api/v2/admin/advanced_options*', async (route) => {
      const response = await route.fetch();
      await route.fulfill({ response, json: { ...(await response.json()), debug: true, resetDataAllowed: false } });
    });
    await page.goto('/admin/fr/advanced_options');
    const button = page.getByRole('button', { name: 'Réinstaller les données' });
    await expect(button).toBeDisabled();
    await expect(button).toHaveAccessibleDescription("Demande l'environnement de développement (APP_ENV=dev).");
    await expect(page.getByRole('button', { name: 'Effacer la base' })).toBeEnabled();
  });
});
