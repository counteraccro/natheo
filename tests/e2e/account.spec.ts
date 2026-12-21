/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Parcours de Mon compte, de Mes options et du lien vers le site, joué dans chaque thème du back-office
 */
import { expect, test, type Page } from '@playwright/test';
import { storageState } from './accounts';
import { labelFor } from './themes';

const toasts = (page: Page) => page.getByRole('region', { name: 'Notifications' });

test.describe('contributeur', () => {
  test.use({ storageState: storageState('contributor') });

  test('profil enregistré, mot de passe refusé avec chaque règle manquante', async ({ page }) => {
    await page.goto('/admin/fr/account');
    await expect(page.getByRole('heading', { level: 1, name: 'Mon compte' })).toBeVisible();

    await page.getByRole('textbox', { name: /^Prénom/ }).fill(labelFor('Dominique'));
    await page.getByRole('button', { name: 'Enregistrer le profil' }).click();
    await expect(toasts(page)).toContainText('Profil enregistré.');

    await page.getByLabel('Mot de passe actuel').fill('pas-le-bon');
    await page.getByLabel('Nouveau mot de passe').fill('court');
    await page.getByRole('button', { name: 'Changer le mot de passe' }).click();
    await expect(page.getByText('Le mot de passe doit contenir au moins 8 caractères.')).toBeVisible();
    await expect(page.getByText('Ajoutez une majuscule.')).toBeVisible();
  });

  test('une option est enregistrée dès son choix et relue au rechargement', async ({ page }) => {
    await page.goto('/admin/fr/account/options');
    await expect(page.getByRole('heading', { level: 1, name: 'Mes options' })).toBeVisible();
    const display = page.getByLabel('Nom affiché sur le site');
    const initial = await display.inputValue();
    const next = initial === 'login' ? 'email' : 'login';

    await display.selectOption(next);
    await expect(page.getByText('Enregistré', { exact: true })).toBeVisible();
    await page.reload();
    await expect(display).toHaveValue(next);

    await display.selectOption(initial);
    await expect(page.getByText('Enregistré', { exact: true })).toBeVisible();
  });

  test('Voir le site ouvre le site public dans un nouvel onglet', async ({ page, context }) => {
    await page.goto('/admin/fr/account');
    // Natheo-Studio a ce menu dans la barre latérale et dans l'en-tête
    await page.getByRole('button', { name: 'Menu utilisateur' }).first().click();
    const site = page.getByRole('menuitem', { name: 'Voir le site (nouvel onglet)' });
    await expect(site).toHaveAttribute('target', '_blank');
    const href = (await site.getAttribute('href')) ?? '';
    expect(href).not.toBe('');
    // L'adresse du site peut viser un autre hôte que le serveur de test : sa réponse est simulée
    const address = new URL(href, page.url()).href;
    await context.route(address, (route) => route.fulfill({ contentType: 'text/html', body: 'site' }));

    const [popup] = await Promise.all([page.waitForEvent('popup'), site.click()]);
    await popup.waitForLoadState();
    expect(popup.url()).toBe(address);
    await expect(page.getByRole('heading', { level: 1, name: 'Mon compte' })).toBeVisible();
    await popup.close();
  });
});
