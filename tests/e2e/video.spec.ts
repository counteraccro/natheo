/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Vidéos dans l'éditeur de texte, jouées dans chaque thème du back-office : vidéo de la médiathèque, puis lien YouTube
 * enregistré sans requête chez l'hébergeur
 */
import { expect, test, type Locator, type Page } from '@playwright/test';
import { storageState } from './accounts';
import { currentTheme, labelFor } from './themes';
import { FAQ_LIST } from './themes/theme';

const toasts = (page: Page) => page.getByRole('region', { name: 'Notifications' });
const question = (page: Page) => page.getByRole('group', { name: 'Modifier la question' });
const editable = (scope: Locator) => scope.locator('[contenteditable="true"]:visible');
const videoDialog = (page: Page) => page.getByRole('dialog', { name: 'Insérer une vidéo' });

/**
 * Ouvre une question de la FAQ des vidéos et lance la commande « Vidéo » de son éditeur
 */
const openVideoDialog = async (page: Page, title: string): Promise<void> => {
  await currentTheme().openList(page, FAQ_LIST);
  await currentTheme().openRow(page, 'FAQ Vidéo', FAQ_LIST);
  await page.getByRole('button', { name: title, exact: true }).click();
  await currentTheme().editorInsert(page, question(page), 'Vidéo');
  await expect(videoDialog(page)).toBeVisible();
};

/**
 * Hôtes de YouTube et Dailymotion appelés par la page
 */
const watchHosts = (page: Page): string[] => {
  const calls: string[] = [];
  page.on('request', (request) => {
    const host = new URL(request.url()).hostname;
    if (/(youtube|ytimg|dailymotion|dmcdn)\./.test(host)) calls.push(host);
  });
  return calls;
};

test.describe('administrateur', () => {
  test.use({ storageState: storageState('admin') });

  test('vidéo choisie dans la médiathèque, lue dans le texte', async ({ page }) => {
    await openVideoDialog(page, labelFor('Question vidéo'));
    await videoDialog(page).getByRole('button', { name: 'Choisir dans la médiathèque' }).click();

    const picker = page.getByRole('dialog', { name: 'Choisir une vidéo' });
    await picker.getByRole('button', { name: 'Vidéos', exact: true }).click();
    await picker.getByRole('button', { name: /Logo animé$/ }).click();
    await expect(picker).toContainText('Choix : Logo animé');
    await picker.getByRole('button', { name: 'Choisir' }).click();

    await expect(videoDialog(page)).toContainText('0:10');
    await expect(videoDialog(page)).toContainText('Fichier vidéo du site');
    await expect(videoDialog(page).getByRole('textbox', { name: /^Titre de la vidéo/ })).toHaveValue('Logo animé');
    await videoDialog(page).getByRole('button', { name: 'Insérer la vidéo' }).click();

    await expect(editable(question(page)).locator('video[src*="/assets/"]')).toHaveAttribute(
      'aria-label',
      'Logo animé'
    );
    await expect(editable(question(page))).toContainText('Médiathèque');
    await expect(question(page)).toContainText('Modifications non enregistrées');
  });

  test('lien YouTube enregistré, puis retiré par la barre de la vidéo', async ({ page }) => {
    const calls = watchHosts(page);
    const title = labelFor('Question vidéo');
    await openVideoDialog(page, title);

    const url = videoDialog(page).getByRole('textbox', { name: /^Adresse de la vidéo/ });
    await url.fill('https://example.com/video');
    await videoDialog(page).getByRole('button', { name: 'Insérer la vidéo' }).click();
    await expect(videoDialog(page)).toContainText('Adresse non reconnue');

    await url.fill('https://www.youtube.com/watch?v=aqz-KE-bpKQ');
    await expect(videoDialog(page)).toContainText('Vidéo YouTube · aqz-KE-bpKQ');
    await videoDialog(page)
      .getByRole('textbox', { name: /^Titre de la vidéo/ })
      .fill('Présentation');
    await videoDialog(page).getByRole('button', { name: 'Insérer la vidéo' }).click();

    const embed = editable(question(page)).locator('.natheo-video-embed[data-video-provider="youtube"]');
    await expect(embed).toContainText('Présentation');
    await question(page).getByRole('button', { name: 'Enregistrer' }).click();
    await expect(toasts(page)).toContainText('Question enregistrée.');

    await page.reload();
    await page.getByRole('button', { name: title, exact: true }).click();
    await expect(embed).toContainText('Présentation');
    await expect(editable(question(page)).locator('iframe')).toHaveCount(0);

    await embed.click();
    await page.getByRole('toolbar', { name: 'Vidéo' }).getByRole('button', { name: 'Retirer la vidéo' }).click();
    await expect(embed).toHaveCount(0);
    await expect(question(page)).toContainText('Modifications non enregistrées');
    expect(calls).toEqual([]);
  });
});
