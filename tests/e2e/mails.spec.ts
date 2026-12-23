/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Parcours du module Emails : envoi de test depuis la liste, objet enregistré, aperçu, email réservé au super
 * administrateur, joué dans chaque thème du back-office
 */
import { expect, test, type Page } from '@playwright/test';
import { accounts, storageState } from './accounts';
import { currentTheme } from './themes';
import { MAIL_LIST } from './themes/theme';

const MAIL = 'Réactivation de compte';
const PASSWORD_MAIL = 'Changement de mot de passe';
const toasts = (page: Page) => page.getByRole('region', { name: 'Notifications' });

test.describe('administrateur', () => {
  test.use({ storageState: storageState('admin') });

  test('un test part depuis la ligne vers l’adresse de l’utilisateur', async ({ page }) => {
    const theme = currentTheme();
    await theme.openList(page, MAIL_LIST);
    await expect(theme.row(page, MAIL, MAIL_LIST)).toContainText('Le compte concerné');
    await theme.rowAction(page, MAIL, 'Envoyer un test', MAIL_LIST);
    await expect(toasts(page)).toContainText(`Test de « ${MAIL} » envoyé à ${accounts.admin.email}.`);
  });

  test('l’objet est enregistré, relu au rechargement, et repris par l’aperçu', async ({ page }) => {
    const theme = currentTheme();
    await theme.openList(page, MAIL_LIST);
    await theme.openRow(page, MAIL, MAIL_LIST);
    const subject = page.getByRole('textbox', { name: /^Objet \(Français\)/ });
    const initial = await subject.inputValue();

    await subject.fill(`${initial} e2e`);
    await page.getByRole('button', { name: 'Enregistrer', exact: true }).click();
    await expect(toasts(page)).toContainText(`Email « ${MAIL} » enregistré.`);
    await page.reload();
    await expect(subject).toHaveValue(`${initial} e2e`);

    await page.getByRole('button', { name: 'Aperçu', exact: true }).first().click();
    const dialog = page.getByRole('dialog', { name: 'Aperçu en Français' });
    await expect(dialog).toContainText(`${initial} e2e`);
    await expect(dialog.frameLocator('iframe').getByRole('heading', { name: `${initial} e2e` })).toBeVisible();
    await dialog.getByRole('button', { name: 'Fermer', exact: true }).last().click();

    await subject.fill(initial);
    await page.getByRole('button', { name: 'Enregistrer', exact: true }).click();
    await expect(toasts(page)).toContainText(`Email « ${MAIL} » enregistré.`);
  });
});

for (const [role, account, saves] of [
  ['administrateur', 'admin', 0],
  ['super administrateur', 'superAdmin', 1],
] as const) {
  test.describe(`email du lien de mot de passe, ${role}`, () => {
    test.use({ storageState: storageState(account) });

    test(saves ? 'il se modifie' : 'il se consulte sans se modifier', async ({ page }) => {
      const theme = currentTheme();
      await theme.openList(page, MAIL_LIST);
      await theme.openRow(page, PASSWORD_MAIL, MAIL_LIST);
      await expect(page.getByRole('button', { name: 'Aperçu', exact: true }).first()).toBeVisible();
      await expect(page.getByRole('button', { name: 'Enregistrer', exact: true })).toHaveCount(saves);
    });
  });
}

test.describe('contributeur', () => {
  test.use({ storageState: storageState('contributor') });

  test('le module n’est pas ouvert à un contributeur', async ({ page }) => {
    await page.goto(MAIL_LIST.path);
    await expect(page.getByRole('heading', { level: 1, name: MAIL_LIST.title })).toHaveCount(0);
  });
});
