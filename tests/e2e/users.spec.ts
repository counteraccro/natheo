/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Parcours du module Utilisateurs dans l'application d'administration, joué dans chaque thème du back-office
 */
import { expect, test, type Page } from '@playwright/test';
import { accounts, storageState } from './accounts';
import { currentTheme, labelFor } from './themes';
import { USER_LIST } from './themes/theme';

const toasts = (page: Page) => page.getByRole('region', { name: 'Notifications' });
const confirmDialog = (page: Page) => page.locator('dialog[open]');
const row = (page: Page, login: string) => currentTheme().row(page, login, USER_LIST);

/** Login propre au projet : les deux thèmes jouent les mêmes parcours sur la même base */
const loginFor = (login: string): string => labelFor(login).replace(' ', '-').toLowerCase();

/**
 * Crée un utilisateur contributeur par le formulaire
 */
const createUser = async (page: Page, login: string): Promise<void> => {
  await page.goto('/admin/fr/users/new');
  await page.getByRole('textbox', { name: /^Adresse email/ }).fill(`${login}@e2e.natheo.test`);
  await page.getByRole('textbox', { name: /^Login/ }).fill(login);
  await page.getByRole('radio', { name: /^Contributeur/ }).check();
  await page.getByRole('button', { name: 'Créer', exact: true }).click();
  await expect(toasts(page)).toContainText(`Utilisateur ${login} créé`);
  await expect(page).toHaveURL(/\/admin\/fr\/users\/\d+$/);
};

test.describe('super administrateur', () => {
  test.use({ storageState: storageState('superAdmin') });

  test('création, modification puis liste filtrée par rôle', async ({ page }) => {
    const login = loginFor('e2e-redacteur');
    await createUser(page, login);
    await expect(page.getByRole('heading', { level: 2, name: 'Accès au compte' })).toBeVisible();

    await page.getByRole('textbox', { name: /^Prénom/ }).fill('Camille');
    await page.getByRole('button', { name: 'Enregistrer' }).first().click();
    await expect(toasts(page)).toContainText(`Utilisateur ${login} enregistré.`);

    await currentTheme().openList(page, USER_LIST);
    await expect(row(page, login)).toBeVisible();
    await page.goto('/admin/fr/users?role=admin');
    await expect(row(page, login)).toHaveCount(0);
  });

  test('désactivation puis anonymisation depuis la liste', async ({ page }) => {
    const login = loginFor('e2e-depart');
    await createUser(page, login);
    const theme = currentTheme();
    await theme.openList(page, USER_LIST);

    await theme.rowAction(page, login, 'Désactiver', USER_LIST);
    await confirmDialog(page).getByRole('button', { name: 'Désactiver' }).click();
    await expect(toasts(page)).toContainText(`Compte de ${login} désactivé.`);
    await expect(row(page, login)).toContainText('Désactivé');

    // Les fixtures remplacent la suppression par l'anonymisation
    await theme.rowAction(page, login, 'Anonymiser', USER_LIST);
    await confirmDialog(page).getByRole('button', { name: 'Anonymiser' }).click();
    await expect(toasts(page)).toContainText(`Compte de ${login} anonymisé.`);
  });
});

test.describe('super administrateur connecté pour le test', () => {
  // Session propre : la prise de contrôle change la session côté serveur, partagée par le fichier de session
  test.use({ storageState: { cookies: [], origins: [] } });

  test('prise de contrôle puis retour à son compte', async ({ page }) => {
    await page.goto('/fr/admin/login');
    await page.getByLabel('Adresse email').fill(accounts.superAdmin.email);
    await page.locator('input[name="password"]').fill(accounts.superAdmin.password);
    await page.getByRole('button', { name: 'Se connecter' }).click();
    await expect(page).toHaveURL(/\/admin\/fr\/dashboard/);

    const login = loginFor('e2e-controle');
    await createUser(page, login);
    await page.getByRole('link', { name: 'Se connecter', exact: true }).click();
    const exit = page.getByRole('link', { name: 'Revenir à mon compte' });
    await expect(exit).toBeVisible();

    await exit.click();
    await expect(exit).toHaveCount(0);
    await expect(page).not.toHaveURL(/_switch_user/);
    await page.goto('/admin/fr/users');
    await expect(row(page, login)).toBeVisible();
  });
});

test.describe('administrateur', () => {
  test.use({ storageState: storageState('admin') });

  test("pas d'accès à la gestion des utilisateurs", async ({ page }) => {
    await page.goto('/admin/fr/users');
    await expect(page.getByRole('heading', { level: 1, name: 'Utilisateurs' })).toHaveCount(0);
    await expect(page.getByRole('link', { name: 'Utilisateurs', exact: true })).toHaveCount(0);
  });
});
