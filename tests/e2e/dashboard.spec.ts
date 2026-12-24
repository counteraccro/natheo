/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tableau de bord, recherche globale et notifications de l'application d'administration, joués dans chaque thème du
 * back-office
 */
import { expect, test, type Locator, type Page } from '@playwright/test';
import { storageState } from './accounts';

/**
 * Suffixe des données propres au projet (notifications en double dans seed.php)
 */
const suffix = (): string => (test.info().project.name === 'natheo_atelier' ? 'Atelier' : 'Studio');

const isAtelier = (): boolean => test.info().project.name === 'natheo_atelier';

const notification = (page: Page, text: string): Locator => page.getByRole('listitem').filter({ hasText: text });

/**
 * Action sur une notification : actions de ligne dans Natheo-Studio, volet de la notification ouverte dans
 * Natheo-Atelier
 */
const notificationAction = async (page: Page, text: string, action: string): Promise<void> => {
  const item = notification(page, text);
  if (isAtelier()) {
    await item.getByRole('link').click();
    await page.getByRole('article').getByRole('button', { name: action }).click();
  } else {
    await item.hover();
    await item.getByRole('button', { name: action }).click();
  }
};

test.describe('administrateur', () => {
  test.use({ storageState: storageState('admin') });

  test('la racine ouvre le tableau de bord et ses statistiques', async ({ page }) => {
    await page.goto('/admin/fr/');
    await expect(page).toHaveURL(/\/admin\/fr\/dashboard$/);
    await expect(page.getByRole('heading', { level: 1, name: 'Tableau de bord' })).toBeVisible();
    await expect(page.getByText('Pages publiées')).toBeVisible();
    await expect(page.getByText('Derniers commentaires')).toBeVisible();
  });

  test('recherche globale classée par type', async ({ page }) => {
    await page.goto('/admin/fr/search?q=Archivage');
    await expect(page.getByText('Archivage Studio').first()).toBeVisible();
    await expect(page.getByText('Archivage Atelier').first()).toBeVisible();

    await page
      .getByRole('group', { name: 'Types de résultats' })
      .getByRole('button', { name: /^Pages/ })
      .click();
    await expect(page).toHaveURL(/type=page/);
    await expect(page.getByText('Archivage Studio').first()).toBeVisible();
  });

  test('notifications ouvertes par la cloche, lues puis supprimées', async ({ page }) => {
    await page.goto('/admin/fr/dashboard');
    await page.getByRole('button', { name: /^Notifications, \d+ non lues?$/ }).click();
    await expect(page).toHaveURL(/\/admin\/fr\/notifications$/);
    await expect(page.getByRole('heading', { level: 1, name: /^Notifications/ })).toBeVisible();

    const comment = `Elsa ${suffix()}`;
    await notificationAction(page, comment, 'Marquer comme lue');
    await page.getByRole('button', { name: /^Non lues/ }).click();
    await expect(page).toHaveURL(/read=false/);
    await expect(notification(page, comment)).toHaveCount(0);

    await page.getByRole('button', { name: /^Toutes/ }).click();
    const account = `compte-${suffix().toLowerCase()}`;
    await notificationAction(page, account, 'Supprimer');
    const dialog = page.getByRole('dialog', { name: 'Supprimer cette notification ?' });
    await dialog.getByRole('button', { name: 'Supprimer' }).click();
    await expect(page.getByText('Notification supprimée')).toBeVisible();
    await expect(notification(page, account)).toHaveCount(0);
  });
});
