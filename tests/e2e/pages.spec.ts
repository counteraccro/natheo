/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Parcours du module Pages dans l'application d'administration, joué dans chaque thème du back-office : création,
 * publication, brouillon d'une page en ligne, actions de l'éditeur, archivage et suppression refusée d'une page d'un
 * menu
 */
import { expect, test, type Page } from '@playwright/test';
import { storageState } from './accounts';
import { currentTheme, labelFor } from './themes';
import { PAGE_LIST } from './themes/theme';

const LANGUAGES = ['Français', 'Anglais', 'Espagnol'];

const toasts = (page: Page) => page.getByRole('region', { name: 'Notifications' });
const confirmDialog = (page: Page) => page.locator('dialog[open]');

/**
 * Remplit le titre de chaque langue, l'adresse étant tirée du titre
 */
const fillTitles = async (page: Page, title: string): Promise<void> => {
  for (const language of LANGUAGES) {
    await page.getByRole('radio', { name: language }).click();
    await page.getByRole('textbox', { name: `Titre (${language})` }).fill(`${title} ${language}`);
  }
  await page.getByRole('radio', { name: 'Français' }).click();
};

test.describe('administrateur', () => {
  test.use({ storageState: storageState('admin') });

  test('création, publication, puis brouillon de la page en ligne publié à son tour', async ({ page }) => {
    const title = labelFor('Page du parcours');
    await page.goto('/admin/fr/pages/new');
    await fillTitles(page, title);

    await page.getByRole('tab', { name: 'Contenu' }).click();
    await page.locator('[contenteditable="true"]').first().click();
    await page.keyboard.type('Premier paragraphe de la page.');

    await page.getByRole('button', { name: 'Créer la page' }).click();
    await expect(toasts(page)).toContainText(`Page « ${title} Français » créée.`);
    await expect(page).toHaveURL(/\/admin\/fr\/pages\/\d+$/);

    await page.getByRole('button', { name: 'Publier', exact: true }).click();
    await confirmDialog(page).getByRole('button', { name: 'Publier' }).click();
    await expect(toasts(page)).toContainText('publiée.');
    await expect(page.getByText('Les modifications de cette page en ligne')).toBeVisible();

    await page.getByRole('tab', { name: 'Informations' }).click();
    await page.getByRole('textbox', { name: 'Titre (Français)' }).fill(`${title} modifiée`);
    await page.getByRole('button', { name: 'Enregistrer le brouillon' }).click();
    await expect(toasts(page)).toContainText('Brouillon de');
    await expect(page.getByText('Vous modifiez le brouillon de cette page')).toBeVisible();

    await page.getByRole('button', { name: 'Publier les modifications' }).click();
    await confirmDialog(page).getByRole('button', { name: 'Publier' }).click();
    await expect(toasts(page)).toContainText(`Page « ${title} modifiée » publiée.`);
    await expect(page.getByText('Vous modifiez le brouillon de cette page')).toHaveCount(0);
  });

  test('actions de l’éditeur : colonne en Natheo-Studio, en-tête et menu « Plus » en Natheo-Atelier', async ({
    page,
  }) => {
    const studio = test.info().project.name === 'natheo_studio';
    const title = labelFor('Page des actions');
    await page.goto('/admin/fr/pages/new');
    await fillTitles(page, title);
    await page.getByRole('button', { name: 'Créer la page' }).click();
    await expect(toasts(page)).toContainText(`Page « ${title} Français » créée.`);
    // L'écran est remonté à l'adresse de la page créée
    await expect(page).toHaveURL(/\/admin\/fr\/pages\/\d+$/);

    // Natheo-Studio : toutes les actions dans la colonne ; Natheo-Atelier : actions principales dans l'en-tête
    const actions = studio ? page.getByRole('complementary', { name: 'Actions de la page' }) : page.getByRole('main');
    await expect(actions.getByRole('button', { name: 'Publier', exact: true })).toBeVisible();
    await expect(actions.getByRole('button', { name: 'Retour' })).toHaveCount(studio ? 1 : 0);
    const openAction = async (name: string): Promise<void> => {
      if (!studio) await page.getByRole('button', { name: 'Plus', exact: true }).click();
      await (studio ? actions.getByRole('button', { name }) : page.getByRole('menuitem', { name })).click();
    };

    await openAction('Désactiver');
    await confirmDialog(page).getByRole('button', { name: 'Désactiver' }).click();
    await expect(toasts(page)).toContainText(`Page « ${title} Français » désactivée.`);
    await openAction('Activer');
    await expect(toasts(page)).toContainText(`Page « ${title} Français » activée.`);
    await expect(page.getByRole('term').filter({ hasText: 'Auteur' })).toBeVisible();
  });

  test('une erreur d’une autre langue ouvre la langue du champ', async ({ page }) => {
    await page.goto('/admin/fr/pages/new');
    await page.getByRole('textbox', { name: 'Titre (Français)' }).fill(labelFor('Page incomplète'));
    await page.getByRole('button', { name: 'Créer la page' }).click();

    const summary = page.getByRole('alert').filter({ hasText: 'Titre (Anglais)' });
    await expect(summary).toBeVisible();
    await summary.getByRole('link', { name: /Titre \(Anglais\)/ }).click();
    await expect(page.getByRole('textbox', { name: 'Titre (Anglais)' })).toBeFocused();
  });

  test('archivage depuis la liste', async ({ page }) => {
    // Titres distincts : le libellé d'un thème n'est jamais le début de celui de l'autre
    const title = test.info().project.name === 'natheo_atelier' ? 'Archivage Atelier' : 'Archivage Studio';
    await currentTheme().openList(page, PAGE_LIST);
    await currentTheme().rowAction(page, title, 'Archiver', PAGE_LIST);
    await confirmDialog(page).getByRole('button', { name: 'Archiver' }).click();
    await expect(toasts(page)).toContainText(`Page « ${title} » archivée.`);
    await expect(currentTheme().row(page, title, PAGE_LIST)).toContainText('Archivée');
  });

  test('suppression refusée d’une page vers laquelle mène un menu', async ({ page }) => {
    await currentTheme().openList(page, PAGE_LIST);
    await currentTheme().rowAction(page, 'Accueil du parcours', 'Supprimer', PAGE_LIST);
    await confirmDialog(page).getByRole('button', { name: 'Supprimer' }).click();
    await expect(toasts(page)).toContainText(/éléments? de menu/);
    await expect(currentTheme().row(page, 'Accueil du parcours', PAGE_LIST)).toBeVisible();
  });
});
