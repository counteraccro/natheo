/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Parcours du module Logs : lecture d'un fichier de log et journal des actions, joué dans chaque thème du back-office
 */
import { expect, test, type Page } from '@playwright/test';
import { storageState } from './accounts';
import { currentTheme } from './themes';

const toasts = (page: Page) => page.getByRole('region', { name: 'Notifications' });
const entries = (page: Page) => page.getByRole('list', { name: "Lignes du fichier, plus récentes d'abord" });
const levels = (page: Page) => page.getByRole('radiogroup', { name: 'Niveau' });
const atelier = (): boolean => test.info().project.name === 'natheo_atelier';

/** Fichier propre au thème joué : chaque projet supprime le sien */
const logFile = (): string => (atelier() ? 'e2eatelier.log' : 'e2estudio.log');

/** Ligne du journal, d'après le libellé de l'élément */
const actionRow = (page: Page, label: string) =>
  atelier()
    ? page.getByRole('list', { name: 'Journal des actions' }).getByRole('listitem').filter({ hasText: label })
    : page.getByRole('row').filter({ hasText: label });

const openAction = async (page: Page, label: string): Promise<void> => {
  const row = actionRow(page, label);
  await (
    atelier() ? row.getByRole('link', { name: label, exact: true }) : row.getByRole('button', { name: 'Consulter' })
  ).click();
};

test.describe('super administrateur', () => {
  test.use({ storageState: storageState('superAdmin') });

  test('lit un fichier par niveau et par texte, puis le supprime', async ({ page }) => {
    await page.goto('/admin/fr/logs');
    await page.getByRole('link', { name: logFile() }).click();
    await expect(page).toHaveURL(/\?file=/);
    await expect(entries(page)).toContainText('Import e2e terminé');
    await expect(entries(page)).toContainText('Import e2e en échec');

    await levels(page)
      .getByRole('radio', { name: /^Erreurs/ })
      .click();
    await expect(entries(page)).toContainText('Import e2e en échec');
    await expect(entries(page)).not.toContainText('Import e2e terminé');

    await levels(page).getByRole('radio', { name: /^Tous/ }).click();
    await page.getByRole('searchbox', { name: 'Rechercher dans le fichier' }).fill('terminé');
    await expect(entries(page)).not.toContainText('Import e2e en échec');
    await expect(entries(page)).toContainText('Import e2e terminé');

    await page.getByRole('button', { name: 'Supprimer', exact: true }).click();
    const dialog = page.locator('dialog[open]');
    await expect(dialog).toContainText(`Supprimer le fichier ${logFile()} ?`);
    await dialog.getByRole('button', { name: 'Supprimer le fichier' }).click();
    await expect(toasts(page)).toContainText(`Fichier ${logFile()} supprimé.`);
    await expect(page.getByRole('link', { name: logFile() })).toHaveCount(0);
  });

  test('filtre les tâches en arrière-plan et consulte une tâche en échec', async ({ page }) => {
    const taskRow = (label: string) =>
      atelier()
        ? page.getByRole('list', { name: 'Tâches en arrière-plan' }).getByRole('listitem').filter({ hasText: label })
        : page.getByRole('row').filter({ hasText: label });
    await page.goto('/admin/fr/logs/tasks');
    await currentTheme().search(page, 'e2e');
    await expect(taskRow('Email e2e envoyé')).toBeVisible();
    await expect(taskRow('e2e-echec.sql')).toBeVisible();

    if (atelier()) {
      await page.getByRole('group', { name: 'État' }).getByRole('button', { name: 'En échec' }).click();
    } else {
      await page.getByRole('combobox', { name: 'État' }).selectOption({ label: 'En échec' });
    }
    await expect(page).toHaveURL(/state=failed/);
    await expect(taskRow('Email e2e envoyé')).toHaveCount(0);

    const row = taskRow('e2e-echec.sql');
    await (
      atelier()
        ? row.getByRole('link', { name: 'e2e-echec.sql', exact: true })
        : row.getByRole('button', { name: 'Consulter' })
    ).click();
    await expect(page).toHaveURL(/\/admin\/fr\/logs\/tasks\/\d+/);
    await expect(page.getByRole('heading', { level: 1 })).toContainText('e2e-echec.sql');
    await expect(page.getByRole('definition').filter({ hasText: 'Disque plein e2e' })).toBeVisible();
    await expect(page.getByRole('definition').filter({ hasText: 'Visite' })).toBeVisible();
  });

  test('filtre le journal, consulte une action et ses champs modifiés', async ({ page }) => {
    await page.goto('/admin/fr/logs/actions');
    await currentTheme().search(page, 'Journal e2e');
    await expect(actionRow(page, 'Journal e2e supprimé')).toBeVisible();
    await expect(actionRow(page, 'Journal e2e modifié')).toBeVisible();

    await page.getByRole('combobox', { name: 'Action' }).selectOption({ label: 'Suppression' });
    await expect(page).toHaveURL(/action=delete/);
    await expect(actionRow(page, 'Journal e2e supprimé')).toBeVisible();
    await expect(actionRow(page, 'Journal e2e modifié')).toHaveCount(0);

    await page.getByRole('combobox', { name: 'Action' }).selectOption({ label: 'Toutes les actions' });
    await openAction(page, 'Journal e2e modifié');
    await expect(page).toHaveURL(/\/admin\/fr\/logs\/actions\/\d+/);
    await expect(page.getByRole('heading', { level: 1 })).toContainText('Journal e2e modifié');
    await expect(page.getByRole('listitem').filter({ hasText: /^Libellé \(Anglais\)$/ })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Toutes ses actions' })).toBeVisible();

    await page.getByRole('link', { name: 'Toutes les actions sur cet élément' }).click();
    await expect(page).toHaveURL(/resource=AdminTag/);
    await expect(actionRow(page, 'Journal e2e supprimé')).toHaveCount(0);
  });
});
