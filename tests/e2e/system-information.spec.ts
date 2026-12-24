/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Parcours des informations système : sections lues sur l'installation, recherche d'une extension PHP, commandes,
 * copie du rapport, refus à l'administrateur, joué dans chaque thème du back-office
 */
import { expect, test } from '@playwright/test';
import { storageState } from './accounts';

test.describe('super administrateur', () => {
  test.use({ storageState: storageState('superAdmin'), permissions: ['clipboard-read', 'clipboard-write'] });

  test('lit les versions, cherche une extension, lit les commandes et copie le rapport', async ({ page }) => {
    await page.goto('/admin/fr/system_information');
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Informations');
    for (const section of ['Nathéo', 'Serveur', 'Base de données', 'Extensions PHP', 'Commandes']) {
      await expect(page.getByRole('heading', { name: section, exact: true })).toBeVisible();
    }
    await expect(page.getByRole('region', { name: 'Nathéo', exact: true }).getByText('Jamais lancée')).toBeVisible();
    const database = page.getByRole('region', { name: 'Base de données' });
    await expect(database.getByText(/^(MySQL|MariaDB|PostgreSQL)$/)).toBeVisible();
    await expect(database.getByText(/_test$/)).toBeVisible();
    await expect(database.getByText('Tables', { exact: true })).toBeVisible();

    const extensions = page.getByRole('region', { name: 'Extensions PHP' });
    await extensions.getByRole('searchbox', { name: 'Rechercher une extension' }).fill('INTL');
    await expect(extensions.getByRole('listitem')).toHaveText(['intl']);
    await extensions.getByRole('searchbox', { name: 'Rechercher une extension' }).fill('extension-absente');
    await expect(extensions.getByText('Aucune extension chargée ne contient « extension-absente ».')).toBeVisible();

    const purge = page.getByRole('region', { name: 'Commandes' }).getByRole('row', { name: /natheo:action-log:purge/ });
    await expect(purge).toContainText('Une fois par jour (tâche planifiée)');

    await page.getByRole('button', { name: 'Copier le rapport' }).click();
    await expect(page.getByText('Rapport copié dans le presse-papiers.')).toBeVisible();
    const report = await page.evaluate(() => navigator.clipboard.readText());
    expect(report).toContain('## Base de données');
    expect(report).toMatch(/Nom de la base : \S+_test/);
    expect(report).toContain('natheo:action-log:purge : Une fois par jour (tâche planifiée)');
  });
});

test.describe('administrateur', () => {
  test.use({ storageState: storageState('admin') });

  test("n'a pas accès aux informations système", async ({ page }) => {
    await page.goto('/admin/fr/system_information');
    await expect(page.getByText('Page introuvable').first()).toBeVisible();
  });
});
