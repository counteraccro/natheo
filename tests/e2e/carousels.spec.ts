/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Parcours du module Carrousels dans l'application d'administration, joué dans chaque thème du back-office : images
 * choisies et envoyées, ordre au clavier, légendes, aperçu, corbeille de la médiathèque, consultation et carrousels
 * d'une page, d'un texte et d'une réponse de FAQ parcourus dans chaque thème du site
 */
import { expect, test, type Locator, type Page } from '@playwright/test';
import { storageState } from './accounts';
import { currentTheme, labelFor } from './themes';
import { CAROUSEL_LIST, FAQ_LIST } from './themes/theme';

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
    const preview = page.frameLocator('iframe').getByRole('region', { name: title });
    await expect(preview.getByRole('list', { name: 'Images' }).getByRole('listitem')).toHaveCount(3);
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

test.describe('super administrateur', () => {
  test.use({ storageState: storageState('superAdmin') });

  /**
   * Choisit le thème du site public
   */
  const chooseTheme = async (page: Page, theme: string): Promise<void> => {
    await page.goto('/admin/fr/system-options?category=site');
    const field = page.getByRole('combobox', { name: /^Thème du site/ });
    if ((await field.locator('option:checked').innerText()).includes(theme)) return;
    await field.selectOption({ label: theme });
    await expect(page.getByText('Enregistré', { exact: true })).toBeVisible();
  };

  test('carrousel ajouté à une page, parcouru au clavier dans chaque thème, puis suppression refusée', async ({
    page,
  }) => {
    test.setTimeout(90_000);
    const title = labelFor('Page illustrée');
    await page.goto('/admin/fr/pages/new');
    for (const language of ['Français', 'Anglais', 'Espagnol']) {
      await page.getByRole('radio', { name: language }).click();
      await page.getByRole('textbox', { name: `Titre (${language})` }).fill(`${title} ${language}`);
    }
    const slug = await page
      .getByRole('radio', { name: 'Français' })
      .click()
      .then(() => page.getByRole('textbox', { name: /^Adresse \(Français\)/ }).inputValue());

    await page.getByRole('tab', { name: 'Contenu' }).click();
    await page.getByRole('button', { name: 'Actions du bloc 1' }).click();
    await page.getByRole('menuitem', { name: 'Supprimer' }).click();
    await dialog(page).getByRole('button', { name: 'Supprimer' }).click();
    await page.getByRole('button', { name: 'Carrousel', exact: true }).click();
    await page.getByRole('combobox', { name: 'Choisir un carrousel' }).fill('Interne');
    await page.getByRole('option', { name: /Carrousel Interne/ }).click();
    await page.getByRole('button', { name: 'Créer la page' }).click();
    await expect(toasts(page)).toContainText('créée.');
    await page.getByRole('button', { name: 'Publier', exact: true }).click();
    await dialog(page).getByRole('button', { name: 'Publier' }).click();
    await expect(toasts(page)).toContainText('publiée.');

    for (const theme of ['Natheo-Base', 'StormFront', 'Natheo-Horizon']) {
      await chooseTheme(page, theme);
      await page.goto(`/fr/page/${slug}`);
      const carousel = page.getByRole('region', { name: 'Carrousel Interne' });
      const list = carousel.getByRole('list', { name: 'Images' });
      await expect(list.getByRole('listitem')).toHaveCount(2);
      await expect(carousel).toContainText('Le port au matin');
      await list.focus();
      await page.keyboard.press('ArrowRight');
      await expect(list.getByRole('listitem').nth(1)).toBeInViewport({ ratio: 0.9 });
      await expect(carousel.getByRole('button', { name: 'Image suivante' })).toHaveAttribute('aria-disabled', 'true');
    }

    await currentTheme().openList(page, CAROUSEL_LIST);
    await currentTheme().rowAction(page, 'Carrousel Interne', 'Supprimer', CAROUSEL_LIST);
    await dialog(page).getByRole('button', { name: 'Supprimer' }).click();
    await expect(toasts(page)).toContainText('Ce carrousel est affiché par');
    await expect(row(page, 'Carrousel Interne')).toBeVisible();
  });

  /**
   * Insère le carrousel « Carrousel Interne » avec l'éditeur de texte
   */
  const insertCarousel = async (page: Page, scope: Locator): Promise<void> => {
    await currentTheme().editorInsert(page, scope, 'Carrousel');
    const choice = page.getByRole('dialog', { name: 'Insérer un carrousel' });
    await choice.getByRole('combobox', { name: 'Choisir un carrousel' }).fill('Interne');
    await choice.getByRole('option', { name: /Carrousel Interne/ }).click();
    await choice.getByRole('button', { name: 'Insérer', exact: true }).click();
    await expect(scope.locator('.natheo-editor-carousel')).toContainText('Carrousel Interne');
  };

  test('carrousel inséré dans un texte et une réponse de FAQ, affiché dans chaque thème', async ({ page }) => {
    test.setTimeout(90_000);
    const question = labelFor('Question carrousel');
    await currentTheme().openList(page, FAQ_LIST);
    await currentTheme().openRow(page, 'FAQ Illustrée', FAQ_LIST);
    await page.getByRole('button', { name: question, exact: true }).click();
    const answer = page.getByRole('group', { name: 'Modifier la question' });
    await insertCarousel(page, answer);
    await answer.getByRole('button', { name: 'Enregistrer' }).click();
    await expect(toasts(page)).toContainText('Question enregistrée.');
    await page.reload();
    await page.getByRole('button', { name: question, exact: true }).click();
    await expect(answer.locator('.natheo-editor-carousel')).toContainText('Carrousel Interne');

    const title = labelFor('Page au texte illustré');
    await page.goto('/admin/fr/pages/new');
    for (const language of ['Anglais', 'Espagnol', 'Français']) {
      await page.getByRole('radio', { name: language }).click();
      await page.getByRole('textbox', { name: `Titre (${language})` }).fill(`${title} ${language}`);
    }
    const slug = await page.getByRole('textbox', { name: /^Adresse \(Français\)/ }).inputValue();
    await page.getByRole('tab', { name: 'Contenu' }).click();
    await page.getByRole('radio', { name: 'Deux blocs empilés' }).press('Space');
    await insertCarousel(page, page.getByRole('main'));
    await page.getByRole('main').getByRole('button', { name: 'FAQ', exact: true }).click();
    await page.getByRole('combobox', { name: 'Choisir une FAQ' }).fill('Illustrée');
    await page.getByRole('option', { name: /FAQ Illustrée/ }).click();
    await page.getByRole('button', { name: 'Créer la page' }).click();
    await expect(toasts(page)).toContainText('créée.');
    await page.getByRole('button', { name: 'Publier', exact: true }).click();
    await dialog(page).getByRole('button', { name: 'Publier' }).click();
    await expect(toasts(page)).toContainText('publiée.');

    for (const theme of ['Natheo-Base', 'StormFront', 'Natheo-Horizon']) {
      await chooseTheme(page, theme);
      await page.goto(`/fr/page/${slug}`);
      const carousels = page.getByRole('region', { name: 'Carrousel Interne' });
      await expect(carousels).toHaveCount(1);
      await expect(carousels.getByRole('list', { name: 'Images' }).getByRole('listitem')).toHaveCount(2);
      await page
        .locator('summary')
        .filter({ hasText: new RegExp(`^\\s*${question}\\s*$`) })
        .click();
      await expect(carousels).toHaveCount(2);
      const images = carousels.nth(1).getByRole('list', { name: 'Images' });
      await images.focus();
      await page.keyboard.press('ArrowRight');
      await expect(images.getByRole('listitem').nth(1)).toBeInViewport({ ratio: 0.9 });
    }
  });
});
