/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Images des données de démonstration : captures du back-office et du site local, puis images d'en-tête et fiche produit
 *
 * node tools/demo-captures/capture.mjs <admin|site|scenes> [filtre sur le nom]
 */
import { chromium } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import { mkdirSync } from 'node:fs';
import { DEST, H, HEADERS, RAW, SHEET, W } from './scenes.mjs';

const BASE = process.env.BASE_URL ?? 'http://dev.natheo:8888';
const ACCOUNT = 'superadmin@natheo.com';
const LOCALES = ['fr', 'en', 'es'];
const VIEWPORTS = {
    desktop: { width: 1440, height: 900 },
    laptop: { width: 1280, height: 800 },
    tablet: { width: 768, height: 1024 },
    phone: { width: 390, height: 844 },
};
const HIDE =
    '.sf-toolbar,.sf-minitoolbar,.sf-toolbarreset,.fixed.z-\\[85\\]{display:none!important}*{caret-color:transparent!important}';

const [mode, filter = ''] = process.argv.slice(2);
const wanted = (name) => name.includes(filter);
mkdirSync(RAW, { recursive: true });

const sql = (query) =>
    execFileSync('php', ['bin/console', 'dbal:run-sql', '--no-ansi', query], {
        stdio: ['ignore', 'pipe', 'inherit'],
    }).toString();
const id = (query) => {
    const found = sql(query).match(/^\s+(\d+)\s*$/m);
    if (found === null) {
        throw new Error('Élément de démonstration introuvable : ' + query);
    }
    return found[1];
};
const pageId = (slug) => id(`SELECT page_id FROM page_translation WHERE url = '${slug}' AND locale = 'fr'`);
const setSiteTheme = (theme) => {
    sql("DELETE FROM option_system WHERE `key` = 'site_theme'");
    if (theme !== null) {
        sql(
            `INSERT INTO option_system (\`key\`, value, created_at, update_at) VALUES ('site_theme', '${theme}', NOW(), NOW())`
        );
    }
};
const ACCOUNT_ID = `(SELECT id FROM user WHERE email = '${ACCOUNT}')`;
const setAdminTheme = (theme) => {
    sql(`DELETE FROM option_user WHERE \`key\` = 'admin_theme' AND user_id = ${ACCOUNT_ID}`);
    if (theme !== null) {
        sql(
            `INSERT INTO option_user (user_id, \`key\`, value, created_at, update_at) VALUES (${ACCOUNT_ID}, 'admin_theme', '${theme}', NOW(), NOW())`
        );
    }
};

/**
 * Image brute pour les mises en scène, et JPEG de la médiathèque pour un nom en « cap- »
 */
async function shoot(page, url, name, { before = null, scrollY = 0 } = {}) {
    if (!wanted(name)) {
        return;
    }
    await page.goto(BASE + url, { waitUntil: 'networkidle' });
    await page.addStyleTag({ content: HIDE });
    await page.evaluate(() => document.fonts.ready);
    await before?.(page);
    if (scrollY) {
        await page.evaluate((y) => window.scrollTo(0, y), scrollY);
    }
    await page.waitForTimeout(900);
    await page.screenshot({ path: `${RAW}${name}.png` });
    if (name.startsWith('cap-')) {
        await page.screenshot({ path: `${DEST}${name}.jpg`, type: 'jpeg', quality: 85, scale: 'css' });
    }
    console.log('ok', name);
}

const context = (browser, locale, { viewport = 'desktop', scheme = 'light' } = {}) =>
    browser.newContext({
        viewport: VIEWPORTS[viewport],
        deviceScaleFactor: 2,
        bypassCSP: true,
        colorScheme: scheme,
        locale,
    });

async function login(page, locale) {
    await page.goto(`${BASE}/${locale}/admin/login`);
    await page.locator('input[type="email"]').fill(ACCOUNT);
    await page.locator('input[name="password"]').fill(ACCOUNT);
    await page.locator('button[type="submit"]').click();
    await page.waitForURL(/\/admin\/..\/dashboard/);
}

async function admin(browser) {
    const pages = pageId('pages-et-dispositions');
    const pending = pageId('natheo-2-2-premieres-pistes');
    const menu = id("SELECT id FROM menu WHERE name = 'Navigation principale'");
    const faq = id("SELECT faq_id FROM faq_translation WHERE title = 'Questions sur l''API v2'");
    // Onglet « Contenu », défilé jusqu'à l'éditeur du premier bloc
    const editor = async (page) => {
        await page.getByRole('tab').nth(1).click();
        const surface = page.locator('.natheo-editor-surface').first();
        await surface.waitFor();
        await page.waitForTimeout(600);
        await surface.evaluate((element) => element.scrollIntoView({ block: 'center' }));
    };

    const open = async (locale) => {
        const page = await (await context(browser, locale)).newPage();
        await login(page, locale);
        return page;
    };

    const screens = async (locale) => {
        const page = await open(locale);
        const a = `/admin/${locale}`;
        await shoot(page, `${a}/dashboard`, `cap-admin-dashboard-${locale}`);
        await shoot(page, `${a}/pages/${pages}`, `cap-admin-page-${locale}`, { before: editor });
        await shoot(page, `${a}/menus/${menu}`, `cap-admin-menu-${locale}`);
        await shoot(page, `${a}/faqs/${faq}`, `cap-admin-faq-${locale}`);
        await shoot(page, `${a}/media`, `cap-admin-media-${locale}`);
        await shoot(page, `${a}/translations/front`, `cap-admin-translate-${locale}`);
        await shoot(page, `${a}/system-options`, `cap-admin-options-${locale}`);
        if (locale === 'en') {
            await shoot(page, `${a}/pages`, 'admin-pages');
            await shoot(page, `${a}/pages/${pending}`, 'admin-page-pending');
            await shoot(page, `${a}/comments`, 'admin-comments');
            await shoot(page, '/api/v2/docs', 'cap-api-docs');
        }
        await page.context().close();
    };
    await Promise.all(LOCALES.map(screens));

    // La disposition est une option du compte, commune aux trois sessions
    setAdminTheme('natheo_atelier');
    try {
        await Promise.all(
            LOCALES.map(async (locale) => {
                const page = await open(locale);
                await shoot(page, `/admin/${locale}/pages/${pages}`, `cap-admin-atelier-${locale}`, {
                    before: (page) => page.getByRole('tab').nth(1).click(),
                });
                await page.context().close();
            })
        );
    } finally {
        setAdminTheme(null);
    }
}

async function site(browser) {
    const front = async (url, name, { viewport, scheme, locale = 'en', ...options } = {}) => {
        if (!wanted(name)) {
            return;
        }
        const session = await context(browser, locale, { viewport, scheme });
        // Bandeau de consentement refusé d'avance : il couvrirait le bas de chaque capture
        await session.addInitScript(() =>
            localStorage.setItem(
                'frontConsent',
                JSON.stringify({ choice: 'refused', date: new Date().toISOString(), resetAt: null })
            )
        );
        await shoot(await session.newPage(), url, name, options);
        await session.close();
    };
    const phone = { viewport: 'phone' };
    const dark = { scheme: 'dark' };
    const openPanel = (label) => (page) =>
        page.locator('header').getByRole('button', { name: label, exact: true }).click();

    const shots = [
        () =>
            front('/fr/page/fonctionnalites', 'cap-front-megamenu-fr', {
                locale: 'fr',
                before: openPanel('Fonctionnalités'),
            }),
        () => front('/en/page/features', 'cap-front-megamenu-en', { before: openPanel('Features') }),
        () =>
            front('/es/page/funcionalidades', 'cap-front-megamenu-es', {
                locale: 'es',
                before: openPanel('Funcionalidades'),
            }),
        () => front('/en/', 'cap-front-horizon'),
        () => front('/en/', 'cap-front-horizon-dark', dark),
        () => front('/en/', 'front-home-laptop', { viewport: 'laptop' }),
        () => front('/en/', 'front-home-tablet', { viewport: 'tablet' }),
        () => front('/en/', 'front-home-phone', phone),
        () => front('/en/', 'front-home-phone-dark', { ...phone, ...dark }),
        () => front('/en/blog/natheo-2-0-is-out', 'front-blog-desktop'),
        () => front('/en/blog/natheo-2-0-is-out', 'front-blog-desktop-dark', dark),
        () => front('/en/faq/frequently-asked-questions', 'front-faq-phone', { ...phone, scrollY: 520 }),
        () => front('/fr/page/multilingue', 'front-lang-fr', { locale: 'fr' }),
        () => front('/en/page/multilingual', 'front-lang-en'),
        () => front('/es/page/multilingue', 'front-lang-es', { locale: 'es' }),
        () => front('/en/documentation/installation', 'front-docs-tablet', { viewport: 'tablet' }),
        () => front('/en/documentation/installation', 'front-docs-phone', { ...phone, scrollY: 500 }),
        () => front('/en/documentation/installation', 'front-docs-install-desktop', { scrollY: 420 }),
        () =>
            front('/en/documentation/configuration', 'front-docs-config-laptop', { viewport: 'laptop', scrollY: 520 }),
        () => front('/en/documentation/using-the-api', 'front-docs-api-desktop-dark', { ...dark, scrollY: 520 }),
        () => front('/en/documentation/using-the-api', 'front-docs-api-phone', { ...phone, scrollY: 600 }),
        () => front('/en/page/roadmap', 'front-roadmap-desktop', { scrollY: 300 }),
        () => front('/en/page/roadmap', 'front-roadmap-phone-dark', { ...phone, ...dark, scrollY: 420 }),
        () => front('/en/page/contribute', 'front-contribute-desktop-dark', { ...dark, scrollY: 300 }),
        () => front('/en/page/contribute', 'front-contribute-tablet', { viewport: 'tablet', scrollY: 380 }),
    ];
    // Quatre onglets à la fois : au-delà, le serveur local ralentit
    const next = async () => {
        for (let shot = shots.shift(); shot !== undefined; shot = shots.shift()) {
            await shot();
        }
    };
    await Promise.all([next(), next(), next(), next()]);

    setSiteTheme('natheo_base');
    try {
        await front('/en/', 'cap-front-base');
    } finally {
        setSiteTheme(null);
    }
}

async function scenes(browser) {
    const page = await browser.newPage({ viewport: { width: W, height: H } });
    // Page locale : les images des mises en scène sont lues sur le disque
    await page.goto(`file://${DEST}`);
    for (const [name, html] of Object.entries(HEADERS).filter(([name]) => wanted(name))) {
        await page.setContent(html, { waitUntil: 'load' });
        await page.screenshot({ path: `${DEST}${name}.jpg`, type: 'jpeg', quality: 86 });
        console.log('ok', name);
    }
    if (wanted('natheo-product-sheet')) {
        await page.setContent(SHEET, { waitUntil: 'load' });
        await page.pdf({ path: `${DEST}natheo-product-sheet.pdf`, format: 'A4', printBackground: true });
        console.log('ok natheo-product-sheet');
    }
}

const run = { admin, site, scenes }[mode];
if (run === undefined) {
    throw new Error('Usage : capture.mjs <admin|site|scenes> [filtre]');
}
const browser = await chromium.launch();
try {
    await run(browser);
} finally {
    await browser.close();
}
