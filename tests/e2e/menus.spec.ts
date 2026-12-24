/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Parcours du module Menus dans l'application d'administration, joué dans chaque thème du back-office : formulaire
 * du menu, arbre de ses éléments, pages rattachées, menu par défaut et aperçu
 */
import { expect, test, type Page } from '@playwright/test';
import { storageState } from './accounts';
import { currentTheme, labelFor } from './themes';
import { MENU_LIST } from './themes/theme';

const LANGUAGES = ['Français', 'Anglais', 'Espagnol'];

const toasts = (page: Page) => page.getByRole('region', { name: 'Notifications' });
const confirmDialog = (page: Page) => page.locator('dialog[open]');
const row = (page: Page, label: string) => currentTheme().row(page, label, MENU_LIST);
const openList = (page: Page): Promise<void> => currentTheme().openList(page, MENU_LIST);

/**
 * Crée un menu du pied de page par le formulaire, puis attend son édition avec l'arbre
 */
const createMenu = async (page: Page, name: string): Promise<void> => {
  await page.goto('/admin/fr/menus/new');
  await page.getByRole('textbox', { name: 'Nom' }).fill(name);
  await page.getByRole('radio', { name: 'Pied de page' }).check({ force: true });
  await page.getByRole('button', { name: 'Créer', exact: true }).click();
  await expect(toasts(page)).toContainText(`Menu « ${name} » créé.`);
  await expect(page).toHaveURL(/\/admin\/fr\/menus\/\d+$/);
  await expect(page.getByRole('button', { name: 'Ajouter un élément' }).first()).toBeVisible();
};

/**
 * Ajoute au premier niveau un élément qui mène à une page, choisie par la recherche
 */
const addPageElement = async (page: Page, title: string): Promise<void> => {
  await page.getByRole('button', { name: 'Ajouter un élément' }).first().click();
  const line = page.getByRole('group', { name: 'Nouvel élément' });
  await line.getByRole('combobox', { name: /^Page/ }).fill(title);
  await page.getByRole('option', { name: new RegExp(title) }).click();
  await line.getByRole('button', { name: 'Ajouter', exact: true }).click();
  await expect(toasts(page)).toContainText('Élément ajouté.');
};

/**
 * Ajoute au premier niveau un lien externe, au même libellé et à la même adresse dans chaque langue
 */
const addUrlElement = async (page: Page, label: string, url: string): Promise<void> => {
  await page.getByRole('button', { name: 'Ajouter un élément' }).first().click();
  const line = page.getByRole('group', { name: 'Nouvel élément' });
  await line.getByRole('radio', { name: 'Lien externe' }).check({ force: true });
  for (const language of LANGUAGES) {
    await line.getByRole('tab', { name: language }).click();
    await line.getByRole('textbox', { name: `Adresse (${language})` }).fill(url);
    await line.getByRole('textbox', { name: `Libellé (${language})` }).fill(label);
  }
  await line.getByRole('button', { name: 'Ajouter', exact: true }).click();
  await expect(toasts(page)).toContainText('Élément ajouté.');
};

/**
 * Ouvre le menu d'une ligne de l'arbre et choisit une action
 */
const lineAction = async (page: Page, label: string, action: string): Promise<void> => {
  await page.getByRole('button', { name: `Actions de « ${label} »` }).click();
  await page.getByRole('menuitem', { name: action }).click();
};

/**
 * Ouvre ou ferme le panneau d'aperçu de Natheo-Atelier, qui recouvre la droite de l'arbre ; Natheo-Studio montre
 * l'aperçu à côté de l'arbre, sans bouton
 */
const togglePreview = async (page: Page, button: string): Promise<void> => {
  const toggle = page.getByRole('button', { name: button, exact: true });
  if ((await toggle.count()) > 0) {
    await toggle.click();
  }
};

test.describe('administrateur', () => {
  test.use({ storageState: storageState('admin') });

  test('création puis arbre : page, lien externe, déplacement, masquage, aperçu', async ({ page }) => {
    await createMenu(page, labelFor('Menu parcours'));
    await addPageElement(page, 'Accueil du parcours');
    await addUrlElement(page, 'Documentation', 'https://natheo.fr');

    await lineAction(page, 'Documentation', 'Déplacer vers…');
    await confirmDialog(page).getByRole('radio', { name: 'Accueil du parcours' }).check({ force: true });
    await confirmDialog(page).getByRole('button', { name: 'Déplacer' }).click();
    await expect(toasts(page)).toContainText('Élément rangé sous « Accueil du parcours ».');

    const preview = page.frameLocator('iframe[title="Aperçu du menu au rendu du site"]');
    await togglePreview(page, 'Aperçu');
    await expect(preview.getByText('Documentation').first()).toBeAttached();
    await togglePreview(page, "Fermer l'aperçu");

    await lineAction(page, 'Documentation', 'Masquer sur le site');
    await expect(toasts(page)).toContainText('Élément masqué.');
    await expect(page.getByText('Masqué', { exact: true })).toBeVisible();
    await togglePreview(page, 'Aperçu');
    await expect(preview.getByText('Documentation')).toHaveCount(0);
  });

  test('titre de sous-menu : élément sans lien, puis sous-élément', async ({ page }) => {
    await createMenu(page, labelFor('Menu rubriques'));
    await page.getByRole('button', { name: 'Ajouter un élément' }).first().click();
    const line = page.getByRole('group', { name: 'Nouvel élément' });
    await line.getByRole('radio', { name: 'Aucun lien' }).check({ force: true });
    await expect(line.getByRole('textbox', { name: /^Adresse/ })).toHaveCount(0);
    await expect(line.getByRole('combobox', { name: /^Page/ })).toHaveCount(0);
    for (const language of LANGUAGES) {
      await line.getByRole('tab', { name: language }).click();
      await line.getByRole('textbox', { name: `Libellé (${language})` }).fill('Rubrique');
    }
    await line.getByRole('button', { name: 'Ajouter', exact: true }).click();
    await expect(toasts(page)).toContainText('Élément ajouté.');
    await expect(page.getByRole('img', { name: 'Sans lien' })).toBeVisible();

    await lineAction(page, 'Rubrique', 'Ajouter un sous-élément');
    const child = page.getByRole('group', { name: 'Nouveau sous-élément de « Rubrique »' });
    await child.getByRole('combobox', { name: /^Page/ }).fill('Accueil du parcours');
    await page.getByRole('option', { name: /Accueil du parcours/ }).click();
    await child.getByRole('button', { name: 'Ajouter', exact: true }).click();
    await expect(toasts(page)).toContainText('Élément ajouté.');
  });

  test('pages : rattacher puis détacher', async ({ page }) => {
    const name = labelFor('Menu pages');
    await createMenu(page, name);

    await page.getByRole('combobox', { name: 'Rattacher une page' }).fill('Page à rattacher');
    await page.getByRole('option', { name: /Page à rattacher/ }).click();
    await page.getByRole('button', { name: 'Enregistrer' }).first().click();
    await expect(toasts(page)).toContainText(`Menu « ${name} » enregistré.`);
    const pages = page.getByRole('list', { name: 'Pages qui affichent ce menu' });
    await expect(pages).toContainText('Page à rattacher');

    await page.getByRole('button', { name: 'Détacher « Page à rattacher »' }).click();
    await page.getByRole('button', { name: 'Enregistrer' }).first().click();
    await expect(toasts(page)).toContainText(`Menu « ${name} » enregistré.`);
    await expect(page.getByText("Aucune page n'affiche ce menu.")).toBeVisible();
  });

  test('menu par défaut : défini depuis la liste, suppression refusée', async ({ page }) => {
    const name = labelFor('Menu défaut');
    await createMenu(page, name);
    await openList(page);
    await currentTheme().rowAction(page, name, 'Définir par défaut', MENU_LIST);
    await confirmDialog(page).getByRole('button', { name: 'Définir par défaut' }).click();
    await expect(toasts(page)).toContainText(`« ${name} » est le menu par défaut de sa position.`);
    await expect(row(page, name)).toContainText('Par défaut');

    await currentTheme().rowAction(page, 'Menu principal', 'Supprimer', MENU_LIST);
    await confirmDialog(page).getByRole('button', { name: 'Supprimer' }).click();
    await expect(toasts(page)).toContainText('Le menu par défaut ne peut pas être supprimé');
    await expect(row(page, 'Menu principal')).toBeVisible();
  });
});
