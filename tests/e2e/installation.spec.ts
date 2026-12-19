/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Parcours d'installation, en clair et en sombre. L'API est simulée
 */
import { expect, test, type Page, type Route } from '@playwright/test';

const CHECKS = [
  { name: 'php', valid: true, title: 'PHP 8.4.12', detail: 'Version 8.4.1 ou supérieure demandée' },
  { name: 'media', valid: true, title: 'Médiathèque', detail: 'Nathéo peut écrire les médias et leurs vignettes' },
];

const STATUS = {
  state: 'new',
  ready: true,
  checks: CHECKS,
  databaseServers: ['mysql', 'postgresql'],
  siteAddress: 'https://exemple.test',
};

type Answer = { status?: number; body?: object };

/**
 * Réponses de l'API par chemin ; tout autre appel échoue
 * @param page
 * @param answers
 * @returns chemins appelés
 */
async function mockApi(page: Page, answers: Record<string, (route: Route) => Answer>): Promise<string[]> {
  const calls: string[] = [];
  await page.route('**/api/v2/**', async (route) => {
    const path = new URL(route.request().url()).pathname.replace('/api/v2/installation', '');
    calls.push(path);
    const answer = answers[path]?.(route);
    if (answer === undefined) return route.abort();
    const { status = 200, body = {} } = answer;
    return status === 204 ? route.fulfill({ status }) : route.fulfill({ status, json: body });
  });
  return calls;
}

const step = (name: string, token: string | null = null): Answer => ({ body: { step: name, token } });

for (const colorScheme of ['light', 'dark'] as const) {
  test.describe(`affichage ${colorScheme}`, () => {
    test.use({ colorScheme });

    test('installe le site, avec une étape relancée et le worker démarré', async ({ page }) => {
      let schemaFails = true;
      let workerState = 'never_started';
      const calls = await mockApi(page, {
        '': () => ({ body: STATUS }),
        '/database_check': (route) =>
          (route.request().postDataJSON() as { name: string }).name === 'pleine'
            ? {
                body: {
                  usable: false,
                  status: 'not_empty',
                  server: 'MySQL 8.4.6',
                  message: 'La base « pleine » contient déjà des tables.',
                },
              }
            : {
                body: {
                  usable: true,
                  status: 'to_create',
                  server: 'MySQL 8.4.6',
                  message: 'La base « natheo » sera créée.',
                },
              },
        '/site_check': () => ({ status: 204 }),
        '/account_check': (route) =>
          (route.request().postDataJSON() as { email: string }).email.includes('@')
            ? { status: 204 }
            : {
                status: 422,
                body: { status: 422, violations: [{ propertyPath: 'email', message: 'Adresse email invalide' }] },
              },
        '/steps/configuration': () => step('configuration', 'jeton'),
        '/steps/schema': (route) => {
          expect(route.request().headers()['x-installation-token']).toBe('jeton');
          if (!schemaFails) return step('schema');
          schemaFails = false;
          return { status: 500, body: { status: 500, detail: "L'étape a échoué." } };
        },
        '/steps/data': () => step('data'),
        '/steps/demo': () => step('demo'),
        '/steps/finish': () => step('finish', 'worker'),
        '/worker': () => ({ body: { state: workerState, lastSeenAt: null, visitTasks: true } }),
      });

      await page.goto('/');
      await expect(page).toHaveURL(/\/fr\/installation$/);
      await expect(page.locator('html')).toHaveClass(colorScheme === 'dark' ? /dark/ : /^(?!.*dark).*$/);
      await expect(page.getByText('PHP 8.4.12')).toBeVisible();
      await page.getByRole('button', { name: 'Continuer' }).click();

      await expect(page.getByRole('heading', { level: 1 })).toBeFocused();
      await page.getByLabel('Utilisateur').fill('natheo');
      await page.getByLabel('Nom de la base').fill('pleine');
      await page.getByRole('button', { name: 'Tester la connexion' }).click();
      await expect(page.getByText('La base « pleine » contient déjà des tables.')).toBeVisible();
      await expect(page.getByRole('button', { name: 'Continuer' })).toBeDisabled();
      await page.getByLabel('Nom de la base').fill('natheo');
      await page.getByRole('button', { name: 'Tester la connexion' }).click();
      await expect(page.getByText('La base « natheo » sera créée.')).toBeVisible();
      await page.getByRole('button', { name: 'Continuer' }).click();

      await page.getByLabel('Nom du site').fill('Mon site');
      await expect(page.getByLabel('Adresse du site')).toHaveValue('https://exemple.test');
      await page.getByRole('checkbox').check();
      await page.getByRole('button', { name: 'Continuer' }).click();

      await page.getByLabel('Identifiant').fill('Camille');
      await page.getByLabel('Adresse email').fill('camille');
      await page.getByRole('textbox', { name: /^Mot de passe/ }).fill('Motdepasse-2026!');
      await page.getByRole('textbox', { name: /^Confirmation/ }).fill('autre');
      await page.getByRole('button', { name: 'Continuer' }).click();
      await expect(page.getByText('Adresse email invalide')).toBeVisible();
      await page.getByLabel('Adresse email').fill('camille@exemple.test');
      await page.getByRole('textbox', { name: /^Confirmation/ }).fill('Motdepasse-2026!');
      await page.getByRole('button', { name: 'Continuer' }).click();

      await expect(page.getByText('camille@exemple.test')).toBeVisible();
      await page.getByRole('button', { name: 'Installer Nathéo' }).click();
      await expect(page.getByText("L'étape a échoué.")).toBeVisible();
      await expect(page.getByRole('button', { name: 'Modifier les accès à la base' })).toBeVisible();
      await page.getByRole('button', { name: 'Réessayer' }).click();

      await expect(page.getByRole('heading', { level: 1 })).toHaveText('Mon site est installé');
      expect(calls.filter((path) => path.startsWith('/steps/'))).toEqual([
        '/steps/configuration',
        '/steps/schema',
        '/steps/schema',
        '/steps/data',
        '/steps/demo',
        '/steps/finish',
      ]);
      await expect(page.getByText('php bin/console messenger:consume async')).toBeVisible();
      await expect(page.getByRole('status')).toContainText('Jamais lancée');
      await expect(page.getByRole('status')).toContainText('pendant les visites du site');
      workerState = 'active';
      await expect(page.getByRole('status')).toHaveText('Active', { timeout: 15_000 });
      await expect(page.getByRole('link', { name: 'Se connecter' })).toHaveAttribute('href', '/fr/admin/login');
    });
  });
}

test('signale un serveur à corriger et change de langue', async ({ page }) => {
  await mockApi(page, {
    '': (route) => ({
      body: {
        ...STATUS,
        ready: false,
        checks: [
          {
            name: 'media',
            valid: false,
            title: new URL(route.request().url()).searchParams.get('locale') === 'en' ? 'Read-only' : 'Lecture seule',
            detail: 'public/assets/natheotheque',
          },
        ],
      },
    }),
  });
  await page.goto('/fr/installation');
  await expect(page.getByText('Lecture seule')).toBeVisible();
  await expect(page.getByRole('button', { name: 'Continuer' })).toHaveCount(0);
  await page.getByRole('combobox').selectOption('en');
  await expect(page).toHaveURL(/\/en\/installation$/);
  await expect(page.getByText('Read-only')).toBeVisible();
  await expect(page.locator('html')).toHaveAttribute('lang', 'en');
});

test('garde son plan dans un petit écran, sans défilement horizontal', async ({ page }) => {
  await page.setViewportSize({ width: 360, height: 740 });
  await mockApi(page, { '': () => ({ body: STATUS }) });
  await page.goto('/fr/installation');
  await expect(page.getByText('Étape 1 sur 6')).toBeVisible();
  await page.getByRole('button', { name: 'Continuer' }).click();
  await expect(page.getByText('Étape 2 sur 6')).toBeVisible();
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(360);
});
