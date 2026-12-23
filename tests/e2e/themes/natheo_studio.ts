/**
 * @author Gourdon Aymeric
 * @version 1.7
 * Gestes de Natheo-Studio : grille, actions par ligne, barre de sélection et barre fixe de l'éditeur
 */
import { expect } from '@playwright/test';
import { TAG_LIST, type ListScreen, type ThemeScreens } from './theme';

const table = (page: Parameters<ThemeScreens['openList']>[0], list: ListScreen) =>
  page.getByRole('table', { name: list.title });

export const natheoStudio: ThemeScreens = {
  async openList(page, list = TAG_LIST) {
    await page.goto(list.path);
    await expect(page.getByRole('heading', { level: 1, name: list.title })).toBeVisible();
    await expect(table(page, list).getByRole('row').nth(1)).toBeVisible();
  },
  // Le nom d'une ligne commence par sa case à cocher, quand la liste permet la sélection
  row: (page, label) => page.getByRole('row', { name: new RegExp(`(^|Sélectionner )${label} `) }),
  rows: (page, list = TAG_LIST) => table(page, list).getByRole('rowgroup').nth(1).getByRole('row'),
  async rowAction(page, label, action) {
    // Une ligne avec peu d'actions les montre toutes, sinon les dernières passent dans « Plus d'actions »
    const row = natheoStudio.row(page, label);
    const direct = row.getByRole('button', { name: action, exact: true });
    await expect(
      row.getByRole('button', { name: 'Modifier' }).or(row.getByRole('button', { name: 'Consulter' }))
    ).toBeVisible();
    if ((await direct.count()) > 0) {
      await direct.click();
    } else {
      // Un rendu de la liste pendant le clic peut laisser le menu fermé : le clic est rejoué. Le défilement d'un
      // tableau plus large que l'écran fermerait le menu : il est fait avant
      const item = page.getByRole('menuitem', { name: action });
      const more = row.getByRole('button', { name: "Plus d'actions" });
      await more.scrollIntoViewIfNeeded();
      await expect(more).toBeInViewport();
      await expect(async () => {
        if (!(await item.isVisible())) {
          await more.click();
        }
        await expect(item).toBeVisible({ timeout: 1000 });
      }).toPass();
      await item.click();
    }
  },
  rowActions: (page, label) =>
    natheoStudio.row(page, label).getByRole('button', { name: /^(Modifier|Activer|Désactiver)$/ }),
  async openRow(page, label) {
    // « Consulter » remplace « Modifier » pour un élément que l'utilisateur ne peut pas modifier
    await natheoStudio
      .row(page, label)
      .getByRole('button', { name: /^(Modifier|Consulter)$/ })
      .click();
  },
  async backToList(page) {
    await page.getByRole('button', { name: 'Retour' }).first().click();
  },
  async search(page, term) {
    const box = page.getByRole('searchbox', { name: 'Rechercher dans le tableau' });
    await box.fill(term);
    await box.press('Enter');
  },
  async sortByLabel(page) {
    await page.getByRole('button', { name: 'Libellé' }).click();
  },
  async openOptions(page) {
    await page.getByRole('button', { name: 'Options' }).click();
  },
  async bulkAction(page, action) {
    await page.getByRole('button', { name: action }).and(page.locator(':not(tr *)')).click();
  },
  async editorInsert(page, scope, command) {
    await scope
      .getByRole('toolbar', { name: 'Mise en forme' })
      .getByRole('button', { name: command, exact: true })
      .click();
  },
};
