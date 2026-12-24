/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Parcours du module Médiathèque dans l'application d'administration, joué dans chaque thème du back-office :
 * dossiers, envoi, doublon, recherche, déplacement, corbeille et sélecteur de l'éditeur de texte
 */
import { expect, test, type Page } from '@playwright/test';
import { storageState } from './accounts';
import { currentTheme, labelFor } from './themes';
import { FAQ_LIST } from './themes/theme';

interface UploadFile {
  name: string;
  mimeType: string;
  buffer: Buffer;
}

const toasts = (page: Page) => page.getByRole('region', { name: 'Notifications' });
const confirmDialog = (page: Page) => page.locator('dialog[open]');
const rail = (page: Page) => page.getByRole('navigation', { name: 'Dossiers de la médiathèque' });
const content = (page: Page) => page.getByRole('region', { name: 'Contenu de la médiathèque' });
const tray = (page: Page) => page.getByRole('region', { name: 'Envoi des fichiers' });
const bulk = (page: Page) => page.getByRole('region', { name: 'Actions sur la sélection' });
const tile = (page: Page, title: string) =>
  content(page)
    .getByRole('listitem')
    .filter({ has: page.getByText(title, { exact: true }) });
const inspector = (page: Page, title: string) => page.getByRole('complementary', { name: title });
// Les deux thèmes envoient des images différentes, sinon le second projet tomberait sur des doublons
const shade = (color: string): string => (labelFor('x') === 'x' ? color : color.replace(/.$/, 'f'));

/**
 * Ouvre la médiathèque à la racine
 */
const openLibrary = async (page: Page): Promise<void> => {
  await page.goto('/admin/fr/media');
  await expect(page.getByRole('heading', { level: 1, name: 'Médiathèque' })).toBeVisible();
  await expect(content(page)).not.toHaveAttribute('aria-busy', 'true');
};

/**
 * Ouvre un dossier depuis la colonne des dossiers
 */
const openFolder = async (page: Page, name: string): Promise<void> => {
  await rail(page)
    .getByRole('button', { name: new RegExp(`^${name} \\d+$`) })
    .click();
  await expect(content(page).getByText(name, { exact: true }).first()).toBeVisible();
  await expect(content(page)).not.toHaveAttribute('aria-busy', 'true');
};

/**
 * Crée un dossier dans le dossier affiché
 */
const createFolder = async (page: Page, name: string): Promise<void> => {
  await page.getByRole('button', { name: 'Nouveau dossier' }).click();
  await confirmDialog(page).getByRole('textbox', { name: /^Nom/ }).fill(name);
  await confirmDialog(page).getByRole('button', { name: 'Créer' }).click();
  await expect(toasts(page)).toContainText(`Dossier « ${name} » créé`);
};

/**
 * Envoie des fichiers par la fenêtre de choix et attend la fin des envois
 */
const upload = async (page: Page, files: UploadFile[], finished: string): Promise<void> => {
  const chooser = page.waitForEvent('filechooser');
  await page.getByRole('button', { name: 'Ajouter des fichiers' }).first().click();
  await (await chooser).setFiles(files);
  await expect(tray(page).getByRole('status')).toHaveText(finished);
};

/**
 * Coche des éléments de la planche
 */
const select = async (page: Page, titles: string[]): Promise<void> => {
  for (const title of titles) {
    await content(page)
      .getByRole('checkbox', { name: `Sélectionner ${title}`, exact: true })
      .check();
  }
};

/**
 * Image PNG d'une couleur unie, dessinée par le navigateur : chaque couleur donne un fichier différent
 */
const png = async (page: Page, name: string, color: string): Promise<UploadFile> => {
  const bytes = await page.evaluate(async (fill) => {
    const canvas = document.createElement('canvas');
    canvas.width = 48;
    canvas.height = 32;
    const context = canvas.getContext('2d')!;
    context.fillStyle = fill;
    context.fillRect(0, 0, 48, 32);
    const blob = await new Promise<Blob>((resolve) => canvas.toBlob((b) => resolve(b!), 'image/png'));
    return Array.from(new Uint8Array(await blob.arrayBuffer()));
  }, color);
  return { name, mimeType: 'image/png', buffer: Buffer.from(bytes) };
};

/**
 * Vidéo WebM d'une seconde, enregistrée par le navigateur depuis un canevas animé
 */
const webm = async (page: Page, name: string): Promise<UploadFile> => {
  const bytes = await page.evaluate(async () => {
    const canvas = document.createElement('canvas');
    canvas.width = 64;
    canvas.height = 48;
    const context = canvas.getContext('2d')!;
    const recorder = new MediaRecorder(canvas.captureStream(25), { mimeType: 'video/webm' });
    const chunks: Blob[] = [];
    recorder.ondataavailable = (event) => chunks.push(event.data);
    const stopped = new Promise((resolve) => (recorder.onstop = resolve));
    recorder.start();
    const start = performance.now();
    while (performance.now() - start < 1000) {
      context.fillStyle = `hsl(${Math.round(performance.now() - start) % 360}, 70%, 50%)`;
      context.fillRect(0, 0, 64, 48);
      await new Promise((resolve) => setTimeout(resolve, 40));
    }
    recorder.stop();
    await stopped;
    return Array.from(new Uint8Array(await new Blob(chunks, { type: 'video/webm' }).arrayBuffer()));
  });
  return { name, mimeType: 'video/webm', buffer: Buffer.from(bytes) };
};

test.describe('administrateur', () => {
  test.use({ storageState: storageState('admin') });

  test('dossier, envoi, doublon écarté puis recherche', async ({ page }) => {
    const folder = labelFor('Dossier parcours');
    const prefix = labelFor('parcours').replace(' ', '-');
    await openLibrary(page);
    await createFolder(page, folder);
    await openFolder(page, folder);

    const first = await png(page, `${prefix}-bleu.png`, shade('#1d6fa5'));
    const second = await png(page, `${prefix}-vert.png`, shade('#2f8a4c'));
    await upload(page, [first, second], '2 fichiers ajoutés');
    await expect(tile(page, first.name)).toBeVisible();
    await expect(tile(page, second.name)).toBeVisible();
    await tray(page).getByRole('button', { name: 'Fermer' }).click();

    await upload(page, [{ ...first, name: `${prefix}-copie.png` }], 'Aucun fichier ajouté');
    await expect(tray(page)).toContainText('Déjà présent');
    await tray(page)
      .getByRole('button', { name: /^Ne pas l.ajouter$/ })
      .click();

    await page.getByRole('searchbox', { name: 'Rechercher un média ou un dossier' }).fill(`${prefix}-vert`);
    await expect(page.getByRole('heading', { level: 2, name: `Résultats pour « ${prefix}-vert »` })).toBeVisible();
    await expect(tile(page, second.name)).toBeVisible();
    await expect(tile(page, first.name)).toHaveCount(0);
  });

  test('vidéo envoyée et lue dans le panneau', async ({ page }) => {
    const name = `${labelFor('video').replace(' ', '-')}.webm`;
    await openLibrary(page);
    await upload(page, [await webm(page, name)], '1 fichier ajouté');
    await tile(page, name).getByRole('button').first().click();
    await expect(inspector(page, name).locator('video')).toBeVisible();
  });

  test('déplacement groupé, glisser-déposer, corbeille et restauration', async ({ page }) => {
    const source = labelFor('Envois');
    const target = labelFor('Rangement');
    const prefix = labelFor('range').replace(' ', '-');
    await openLibrary(page);
    await createFolder(page, target);
    await createFolder(page, source);
    await openFolder(page, source);
    const files = [
      await png(page, `${prefix}-1.png`, shade('#aa3300')),
      await png(page, `${prefix}-2.png`, shade('#0033aa')),
    ];
    await upload(page, files, '2 fichiers ajoutés');
    await tray(page).getByRole('button', { name: 'Fermer' }).click();

    await select(
      page,
      files.map((file) => file.name)
    );
    await expect(bulk(page)).toContainText('2 sélectionnés');
    await bulk(page).getByRole('button', { name: 'Déplacer' }).click();
    await confirmDialog(page).getByRole('radio', { name: target }).check();
    await confirmDialog(page).getByRole('button', { name: 'Déplacer ici' }).click();
    await expect(toasts(page)).toContainText(`2 éléments déplacés dans « ${target} »`);
    await expect(tile(page, files[0].name)).toHaveCount(0);

    await openFolder(page, target);
    await tile(page, files[0].name).dragTo(rail(page).getByRole('button', { name: new RegExp(`^${source} \\d+$`) }));
    await expect(toasts(page)).toContainText(`1 élément déplacé dans « ${source} »`);
    await expect(tile(page, files[0].name)).toHaveCount(0);

    await select(page, [files[1].name]);
    await bulk(page).getByRole('button', { name: 'Mettre à la corbeille' }).click();
    await expect(toasts(page)).toContainText('1 élément mis à la corbeille');
    await expect(tile(page, files[1].name)).toHaveCount(0);

    await rail(page)
      .getByRole('button', { name: /^Corbeille/ })
      .click();
    await expect(page.getByRole('heading', { level: 2, name: 'Corbeille' })).toBeVisible();
    await select(page, [files[1].name]);
    await bulk(page).getByRole('button', { name: 'Restaurer' }).click();
    await expect(toasts(page)).toContainText('1 élément restauré');
    await expect(tile(page, files[1].name)).toHaveCount(0);

    await openFolder(page, target);
    await select(page, [files[1].name]);
    await bulk(page).getByRole('button', { name: 'Mettre à la corbeille' }).click();
    await rail(page)
      .getByRole('button', { name: /^Corbeille/ })
      .click();
    await expect(tile(page, files[1].name)).toBeVisible();
    await page.getByRole('button', { name: 'Vider la corbeille' }).click();
    await confirmDialog(page).getByRole('button', { name: 'Vider la corbeille' }).click();
    await expect(toasts(page)).toContainText('supprimé');
    await expect(tile(page, files[1].name)).toHaveCount(0);
  });

  test("suppression refusée d'un média utilisé par une page", async ({ page }) => {
    const title = labelFor('Logo utilisé');
    await openLibrary(page);
    await select(page, [title]);
    await bulk(page).getByRole('button', { name: 'Mettre à la corbeille' }).click();
    await expect(confirmDialog(page)).toContainText(`« ${title} » est utilisé par 1 page, FAQ ou carrousel`);
    await confirmDialog(page).getByRole('button', { name: 'Mettre à la corbeille' }).click();
    await expect(toasts(page)).toContainText('1 élément mis à la corbeille');

    await rail(page)
      .getByRole('button', { name: /^Corbeille/ })
      .click();
    await tile(page, title).getByRole('button').first().click();
    await inspector(page, title).getByRole('button', { name: 'Supprimer définitivement' }).click();
    await confirmDialog(page).getByRole('button', { name: 'Supprimer' }).click();
    await expect(toasts(page)).toContainText('Ce média est utilisé par 1 page, FAQ ou carrousel.');

    await inspector(page, title).getByRole('button', { name: 'Restaurer' }).click();
    await expect(toasts(page)).toContainText('1 élément restauré');
  });

  test("image choisie dans la médiathèque depuis l'éditeur de texte", async ({ page }) => {
    await currentTheme().openList(page, FAQ_LIST);
    await currentTheme().openRow(page, 'FAQ Produit', FAQ_LIST);
    await page.getByRole('button', { name: 'Délai de livraison ?', exact: true }).click();
    const question = page.getByRole('group', { name: 'Modifier la question' });
    await currentTheme().editorInsert(page, question, 'Image');

    const imageDialog = page.getByRole('dialog', { name: 'Insérer une image' });
    await imageDialog.getByRole('button', { name: 'Choisir dans la médiathèque' }).click();
    const picker = page.getByRole('dialog', { name: 'Choisir une image' });
    await picker.getByRole('button', { name: 'Photos', exact: true }).click();
    await picker.getByRole('button', { name: /^Photo partagée/ }).click();
    await expect(picker).toContainText('Choix : Photo partagée');
    await picker.getByRole('button', { name: 'Choisir' }).click();

    await imageDialog.getByRole('button', { name: "Insérer l'image" }).click();
    await expect(question.locator('[contenteditable="true"]:visible img[src*="/assets/"]')).toHaveCount(1);
    await expect(question).toContainText('Modifications non enregistrées');
  });
});

test.describe('contributeur', () => {
  test.use({ storageState: storageState('contributor') });

  test("média d'un autre utilisateur en lecture seule", async ({ page }) => {
    await openLibrary(page);
    await openFolder(page, 'Photos');
    await tile(page, 'Photo partagée').getByRole('button').first().click();
    const panel = inspector(page, 'Photo partagée');
    await expect(panel).toContainText('Son auteur ou un administrateur peut le modifier.');
    await expect(panel.getByRole('textbox', { name: /^Titre/ })).toBeDisabled();
    await expect(panel.getByRole('button', { name: 'Mettre à la corbeille' })).toHaveCount(0);
  });
});
