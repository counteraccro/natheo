/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Mot de passe oublié : demande depuis la page de connexion, lien inconnu refusé
 */
import { expect, test } from '@playwright/test';
import { accounts } from './accounts';

test.describe('visiteur', () => {
  test.beforeEach(({}, testInfo) => {
    test.skip(testInfo.project.name !== 'natheo_studio', 'Pages communes aux thèmes du back-office');
  });

  test('la demande affiche la confirmation, quelle que soit l’adresse', async ({ page }) => {
    await page.goto('/fr/admin/login');
    await page.getByRole('link', { name: 'Mot de passe oublié ?' }).click();
    await expect(page.getByRole('heading', { name: 'Mot de passe oublié' })).toBeVisible();
    await page.getByRole('textbox', { name: 'Adresse email' }).fill(accounts.contributor.email);
    await page.getByRole('button', { name: 'Recevoir le lien' }).click();
    await expect(page.getByRole('heading', { name: 'Vérifiez votre messagerie' })).toBeVisible();
    await expect(page.getByText(accounts.contributor.email)).toBeVisible();

    await page.getByRole('button', { name: 'Refaire une demande' }).click();
    await expect(page.getByRole('textbox', { name: 'Adresse email' })).toBeVisible();
  });

  test('un lien inconnu mène à une nouvelle demande', async ({ page }) => {
    const response = await page.goto('/fr/admin/change-password/lien-inconnu');
    expect(response?.status()).toBe(404);
    await expect(page.getByRole('heading', { name: "Ce lien n'est plus valable" })).toBeVisible();
    await page.getByRole('link', { name: 'Recevoir un nouveau lien' }).click();
    await expect(page.getByRole('heading', { name: 'Mot de passe oublié' })).toBeVisible();
  });
});
