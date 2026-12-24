/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Parcours de la documentation de l'API : Swagger UI sur la spécification complète, appel « Try it out » fait avec la
 * session, refus au contributeur, joué dans chaque thème du back-office
 */
import { expect, test } from '@playwright/test';
import { storageState } from './accounts';

test.describe('administrateur', () => {
  test.use({ storageState: storageState('admin') });

  test("appelle une opération d'administration avec sa session", async ({ page }) => {
    await page.goto('/admin/fr/api_documentation');
    await expect(page.getByRole('heading', { level: 1 })).toHaveText("Documentation de l'API");
    const operations = page.getByRole('region', { name: "Opérations de l'API" });
    await expect(operations.locator('.opblock-tag').first()).toBeVisible({ timeout: 30_000 });
    await expect(page.getByText(/^OpenAPI 3\./)).toBeVisible();

    const otherTag = operations.locator('.opblock-tag[data-tag="AdminTag"]');
    await expect(otherTag).toBeVisible();
    await operations.getByRole('textbox').first().fill('AdminAccount');
    // Swagger UI filtre avec un délai : un clic plus tôt tomberait à côté
    await expect(otherTag).toHaveCount(0);
    await operations.locator('.opblock-tag[data-tag="AdminAccount"]').click();
    const operation = operations.locator('.opblock-get').filter({ hasText: '/api/v2/admin/account' }).first();
    await operation.locator('.opblock-summary-control').click();
    await operation.getByRole('button', { name: 'Try it out' }).click();
    await operation.getByRole('button', { name: 'Execute' }).click();

    await expect(operation.locator('.live-responses-table .response-col_status').last()).toHaveText('200');
    await expect(operation.locator('.curl-command')).toContainText('Authorization: Bearer');
  });
});

test.describe('contributeur', () => {
  test.use({ storageState: storageState('contributor') });

  test("n'a pas accès à la documentation de l'API", async ({ page }) => {
    await page.goto('/admin/fr/api_documentation');
    await expect(page.getByText('Page introuvable').first()).toBeVisible();
  });
});
