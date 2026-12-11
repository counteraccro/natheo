/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Parcours des options système : catégorie ouverte par l'adresse, enregistrement immédiat, formulaire de catégorie
 * avec la protection de sortie, joué dans chaque thème du back-office
 */
import { expect, test, type Page } from '@playwright/test';
import { storageState } from './accounts';

const toasts = (page: Page) => page.getByRole('region', { name: 'Notifications' });
const categories = (page: Page) =>
  page
    .getByRole('list', { name: "Catégories d'options" })
    .or(page.getByRole('navigation', { name: "Catégories d'options" }));

const openCategory = async (page: Page, title: string): Promise<void> => {
  await categories(page)
    .getByRole('link', { name: new RegExp(title) })
    .click();
  await expect(page.getByRole('heading', { name: title, exact: true })).toBeVisible();
};

test.describe('administrateur', () => {
  test.use({ storageState: storageState('admin') });

  test('un administrateur ne voit pas les catégories réservées au super administrateur', async ({ page }) => {
    await page.goto('/admin/fr/system-options');
    await expect(categories(page).getByRole('link', { name: /Site/ }).first()).toBeVisible();
    await expect(categories(page).getByRole('link', { name: /^API/ })).toHaveCount(0);
  });
});

test.describe('super administrateur', () => {
  test.use({ storageState: storageState('superAdmin') });

  test('un interrupteur est enregistré dès son choix et relu au rechargement', async ({ page }) => {
    await page.goto('/admin/fr/system-options?category=comment');
    const moderation = page.getByRole('switch', { name: 'Modération avant publication' });
    const initial = (await moderation.getAttribute('aria-checked')) === 'true';

    await moderation.click();
    await expect(page.getByText('Enregistré', { exact: true })).toBeVisible();
    await page.reload();
    await expect(moderation).toHaveAttribute('aria-checked', String(!initial));

    await moderation.click();
    await expect(page.getByText('Enregistré', { exact: true })).toBeVisible();
  });

  test('un texte est enregistré par le bouton de sa catégorie, la sortie demande confirmation', async ({ page }) => {
    await page.goto('/admin/fr/system-options');
    await openCategory(page, 'Site');
    const name = page.getByRole('textbox', { name: /^Nom du site/ });
    const initial = await name.inputValue();

    await name.fill(`${initial} e2e`);
    await expect(page.getByRole('status').filter({ hasText: /1 (modification )?non enregistrée/ })).toBeVisible();
    await categories(page)
      .getByRole('link', { name: /Emails/ })
      .click();
    const dialog = page.locator('dialog[open]');
    await expect(dialog).toContainText('Quitter la page ?');
    await dialog.getByRole('button', { name: 'Annuler' }).click();

    await page.getByRole('button', { name: 'Enregistrer', exact: true }).click();
    await expect(toasts(page)).toContainText('Option enregistrée');
    await page.reload();
    await expect(name).toHaveValue(`${initial} e2e`);

    await name.fill(initial);
    await page.getByRole('button', { name: 'Enregistrer', exact: true }).click();
    await expect(toasts(page)).toContainText('Option enregistrée');
  });

  test('une adresse invalide est refusée sur son champ', async ({ page }) => {
    await page.goto('/admin/fr/system-options?category=site');
    const address = page.getByRole('textbox', { name: /^Adresse du site/ });
    const initial = await address.inputValue();
    await address.fill('pas une adresse');
    await page.getByRole('button', { name: 'Enregistrer', exact: true }).click();
    await expect(address).toHaveAttribute('aria-invalid', 'true');
    await page.getByRole('button', { name: /^Annuler/ }).click();
    await expect(address).toHaveValue(initial);
  });
});
