/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Parcours du module Carrousels dans l'application d'administration, joué dans chaque thème du back-office : images
 * choisies et envoyées, ordre au clavier, légendes, corbeille de la médiathèque et consultation
 */
import { expect, test, type Page } from '@playwright/test';
import { storageState } from './accounts';
import { currentTheme, labelFor } from './themes';
import { CAROUSEL_LIST } from './themes/theme';

const toasts = (page: Page) => page.getByRole('region', { name: 'Notifications' });
const dialog = (page: Page) => page.locator('dialog[open]');
const row = (page: Page, label: string) => currentTheme().row(page, label, CAROUSEL_LIST);
const images = (page: Page) => page.getByRole('list', { name: 'Images du carrousel' }).getByRole('listitem');
const titleField = (page: Page) => page.getByRole('textbox', { name: 'Titre (Français) (obligatoire)' });

/**
 * Image d'une couleur unie, propre à chaque thème pour ne pas tomber sur un doublon
 */
const png = async (page: Page, name: string): Promise<{ name: string; mimeType: string; buffer: Buffer }> => {
  const bytes = await page.evaluate(
    async (color) => {
      const canvas = Object.assign(document.createElement('canvas'), { width: 120, height: 80 });
      const context = canvas.getContext('2d')!;
      context.fillStyle = color;
      context.fillRect(0, 0, 120, 80);
      const blob = await new Promise<Blob>((resolve) => canvas.toBlob((value) => resolve(value!), 'image/png'));
      return Array.from(new Uint8Array(await blob.arrayBuffer()));
    },
    labelFor('x') === 'x' ? '#7a3b10' : '#7a3b1f'
  );
  return { name, mimeType: 'image/png', buffer: Buffer.from(bytes) };
};

test.describe('administrateur', () => {
  test.use({ storageState: storageState('admin') });

  test('création avec des images choisies et envoyées, ordre au clavier, puis relecture', async ({ page }) => {
    const title = labelFor('Carrousel parcours');
    await page.goto('/admin/fr/carousels/new');
    await titleField(page).fill(title);
    await page.getByRole('radiogroup', { name: 'Format' }).getByText('Avec vignettes', { exact: true }).click();

    await page.getByRole('button', { name: 'Choisir dans la médiathèque' }).click();
    await dialog(page).getByRole('button', { name: 'Photos', exact: true }).click();
    await dialog(page).getByRole('button', { name: 'Vue du phare' }).click();
    await dialog(page).getByRole('button', { name: 'Vue du port' }).click();
    await dialog(page).getByRole('button', { name: 'Ajouter 2 images' }).click();
    await expect(images(page)).toHaveCount(2);

    const chooser = page.waitForEvent('filechooser');
    await page.getByRole('button', { name: 'Envoyer des images' }).click();
    const file = await png(page, `${labelFor('envoi')}.png`);
    await (await chooser).setFiles([file]);
    await expect(images(page)).toHaveCount(3);

    await images(page)
      .nth(2)
      .getByRole('button', { name: /^Monter/ })
      .press('Enter');
    await expect(images(page).nth(1)).toContainText(labelFor('envoi'));
    await images(page).nth(0).getByRole('textbox').fill('Le phare');

    await page.getByRole('button', { name: 'Créer', exact: true }).first().click();
    await expect(toasts(page)).toContainText(`Carrousel « ${title} » créé.`);
    await expect(page).toHaveURL(/\/admin\/fr\/carousels\/\d+$/);

    await page.reload();
    await expect(images(page)).toHaveCount(3);
    await expect(images(page).nth(0)).toContainText('Vue du phare');
    await expect(images(page).nth(0).getByRole('textbox')).toHaveValue('Le phare');
    await expect(images(page).nth(1)).toContainText(labelFor('envoi'));
    await expect(page.getByRole('radio', { name: /Avec vignettes/ })).toBeChecked();

    await page.goto('/admin/fr/media');
    await expect(
      page.getByRole('navigation', { name: 'Dossiers de la médiathèque' }).getByRole('button', { name: /^Carrousels / })
    ).toBeVisible();
  });

  test('désactivation puis suppression depuis la liste', async ({ page }) => {
    const title = labelFor('Carrousel suppression');
    await page.goto('/admin/fr/carousels/new');
    await titleField(page).fill(title);
    await page.getByRole('button', { name: 'Créer', exact: true }).first().click();
    await expect(toasts(page)).toContainText('créé.');

    await currentTheme().openList(page, CAROUSEL_LIST);
    await currentTheme().rowAction(page, title, 'Désactiver', CAROUSEL_LIST);
    await dialog(page).getByRole('button', { name: 'Désactiver' }).click();
    await expect(toasts(page)).toContainText(`Carrousel « ${title} » désactivé.`);
    await currentTheme().rowAction(page, title, 'Supprimer', CAROUSEL_LIST);
    await dialog(page).getByRole('button', { name: 'Supprimer' }).click();
    await expect(toasts(page)).toContainText(`Carrousel « ${title} » supprimé.`);
    await expect(row(page, title)).toHaveCount(0);
  });

  test('titre obligatoire', async ({ page }) => {
    await page.goto('/admin/fr/carousels/new');
    await page.getByRole('button', { name: 'Créer', exact: true }).first().click();
    await expect(page.getByText('Le titre ne peut pas être vide.').first()).toBeVisible();
    await expect(page).toHaveURL(/\/carousels\/new$/);
  });
});

test.describe('contributeur', () => {
  test.use({ storageState: storageState('contributor') });

  test("consultation du carrousel d'un autre", async ({ page }) => {
    await currentTheme().openList(page, CAROUSEL_LIST);
    await expect(currentTheme().rowActions(page, 'Carrousel Interne', CAROUSEL_LIST)).toHaveCount(0);
    const line = row(page, 'Carrousel Interne');
    await line
      .getByRole('link', { name: 'Carrousel Interne' })
      .or(line.getByRole('button', { name: 'Consulter' }))
      .click();

    await expect(images(page)).toHaveCount(2);
    await expect(images(page).nth(0)).toContainText('Le port au matin');
    await expect(page.getByRole('button', { name: 'Choisir dans la médiathèque' })).toHaveCount(0);
    await expect(images(page).getByRole('button')).toHaveCount(0);
  });
});
