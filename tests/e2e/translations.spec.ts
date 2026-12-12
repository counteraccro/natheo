/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Parcours des traductions : texte de l'interface modifié et appliqué sans rechargement, paramètre manquant refusé,
 * retour à la valeur livrée, joué dans chaque thème du back-office
 */
import { expect, test, type Page } from '@playwright/test';
import { storageState } from './accounts';

const toasts = (page: Page) => page.getByRole('region', { name: 'Notifications' });
const row = (page: Page, key: string) => page.getByRole('listitem').filter({ hasText: key });

const openKey = async (page: Page, key: string): Promise<void> => {
  await page.goto('/admin/fr/translations');
  await page.getByRole('link', { name: /^translation( |$)/ }).click();
  await expect(page.getByRole('tab', { name: 'Français' })).toHaveAttribute('aria-selected', 'true');
  await page.getByRole('searchbox', { name: 'Rechercher une clé ou un texte' }).fill(key);
  await expect(page.getByRole('textbox', { name: key, exact: true })).toBeVisible();
};

test.describe('administrateur', () => {
  test.use({ storageState: storageState('admin') });

  test('un texte modifié remplace le texte livré dans l’interface, puis revient à la valeur livrée', async ({
    page,
  }) => {
    await openKey(page, 'translation.edit.save');
    await page.getByRole('textbox', { name: 'translation.edit.save', exact: true }).fill('Enregistrer les textes');
    await page.getByRole('button', { name: 'Enregistrer', exact: true }).click();
    await expect(toasts(page)).toContainText('Traduction enregistrée');
    await expect(page.getByRole('button', { name: 'Enregistrer les textes', exact: true })).toBeVisible();

    await page.reload();
    await expect(page.getByRole('button', { name: 'Enregistrer les textes', exact: true })).toBeVisible();

    await openKey(page, 'translation.edit.save');
    await row(page, 'translation.edit.save').getByRole('button', { name: 'Revenir à la valeur livrée' }).click();
    const dialog = page.locator('dialog[open]');
    await expect(dialog).toContainText('Revenir à la valeur livrée ?');
    await dialog.getByRole('button', { name: 'Revenir à la valeur livrée' }).click();
    await expect(toasts(page)).toContainText('Valeur livrée rétablie');
    await expect(page.getByRole('button', { name: 'Enregistrer', exact: true })).toBeVisible();
  });

  test('un paramètre retiré est refusé sur sa clé, la saisie reste annulable', async ({ page }) => {
    await openKey(page, 'translation.progress.total');
    const field = page.getByRole('textbox', { name: 'translation.progress.total', exact: true });
    await field.fill('sur');
    await page.getByRole('button', { name: 'Enregistrer', exact: true }).click();
    await expect(page.getByRole('alert')).toContainText('Gardez le paramètre {total}');

    await row(page, 'translation.progress.total').getByRole('button', { name: 'Annuler', exact: true }).click();
    await expect(field).toHaveValue('sur {total}');
    await expect(page.getByRole('button', { name: 'Enregistrer', exact: true })).toBeDisabled();
  });
});
