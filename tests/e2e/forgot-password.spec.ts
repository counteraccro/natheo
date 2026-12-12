/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Mot de passe oublié : demande depuis la page de connexion, mot de passe choisi par le lien puis connexion, lien
 * inconnu refusé
 */
import { expect, test } from '@playwright/test';
import { accounts } from './accounts';
import passwordReset from './password-reset.json' with { type: 'json' };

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

  test('le lien reçu permet de choisir un mot de passe puis de se connecter avec lui', async ({ page }) => {
    const link = `/fr/admin/change-password/${passwordReset.key}`;
    await page.goto(link);
    await expect(page.getByRole('heading', { name: 'Choisissez un nouveau mot de passe' })).toBeVisible();
    await page.getByLabel('Nouveau mot de passe').fill(passwordReset.newPassword);
    await page.getByRole('button', { name: 'Enregistrer le mot de passe' }).click();

    await expect(page.getByText('Mot de passe enregistré.')).toBeVisible();
    await page.getByLabel('Adresse email').fill(passwordReset.email);
    await page.locator('input[name="password"]').fill(passwordReset.newPassword);
    await page.getByRole('button', { name: 'Se connecter' }).click();
    await expect(page).toHaveURL(/\/admin\/fr\/dashboard/);

    const response = await page.goto(link);
    expect(response?.status()).toBe(404);
  });

  test('un lien inconnu mène à une nouvelle demande', async ({ page }) => {
    const response = await page.goto('/fr/admin/change-password/lien-inconnu');
    expect(response?.status()).toBe(404);
    await expect(page.getByRole('heading', { name: "Ce lien n'est plus valable" })).toBeVisible();
    await page.getByRole('link', { name: 'Recevoir un nouveau lien' }).click();
    await expect(page.getByRole('heading', { name: 'Mot de passe oublié' })).toBeVisible();
  });
});
