<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Test controller front Index
 */
namespace App\Tests\Controller\Front;

use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\System\UserSession;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageContentType;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\System\Option\SystemOption;
use App\Enum\Front\Template;
use App\Service\Global\Token\TokenHasher;
use App\Tests\AppWebTestCase;
use Symfony\Component\DomCrawler\Crawler;

class IndexControllerTest extends AppWebTestCase
{
    /**
     * Page d'accueil par locale avec le thème par défaut Natheo-Horizon : composant Vue sur l'API v2
     * @return void
     */
    public function testIndex(): void
    {
        $this->createUser();

        foreach ($this->locales as $locale) {
            $this->client->request(
                'GET',
                $this->router->generate('front_index_2', ['locale' => $locale, 'category' => null, 'slug' => null]),
            );
            $this->assertResponseIsSuccessful();
            $this->assertSelectorExists('html[lang="' . $locale . '"]');

            $crawler = $this->client->getCrawler();
            $this->assertStringContainsString(
                'Front/NatheoHorizon/App',
                (string) $this->client->getResponse()->getContent(),
            );

            $props = $this->getVueProps($crawler);
            $this->assertEquals($this->container->getParameter('app.api_v2.prefix'), $props['urls']['api']);
            $this->assertEquals($locale, $props['datas']['locale']);
            $this->assertEquals('front-token-test', $props['datas']['apiToken']);
            $this->assertArrayNotHasKey('apiPageFind', $props['urls']);
        }
    }

    /**
     * Utilisateur connecté au back-office : une seule session API, réutilisée d'une page à l'autre
     * @return void
     */
    public function testIndexLoggedUser(): void
    {
        $this->createApiToken(['token' => TokenHasher::hash('front-token-test'), 'disabled' => false]);
        $user = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $this->client->loginUser($user, 'admin');
        $url = $this->router->generate('front_index_2', ['locale' => 'fr', 'category' => null, 'slug' => null]);

        $this->client->request('GET', $url);
        $this->assertResponseIsSuccessful();
        $this->client->request('GET', $url);
        $this->assertResponseIsSuccessful();

        $sessions = $this->em->getRepository(UserSession::class)->findBy(['user' => $user->getId()]);
        $this->assertCount(1, $sessions);
    }

    /**
     * Une locale non supportée ne correspond à aucune route
     * @return void
     */
    public function testIndexUnsupportedLocale(): void
    {
        $this->createUser();
        $this->client->request('GET', '/de/');
        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * Site fermé : page de maintenance en 503
     * @return void
     */
    public function testIndexCloseSite(): void
    {
        $this->createUser();
        $this->setSystemOption(SystemOption::SITE_OPEN, false);

        $this->client->request(
            'GET',
            $this->router->generate('front_index_2', ['locale' => 'fr', 'category' => null, 'slug' => null]),
        );
        $this->assertResponseStatusCodeSame(503);
        $this->assertSelectorTextContains(
            'h1',
            $this->translator->trans('front_error.closed_site.block_title', domain: 'front_error'),
        );
    }

    /**
     * Les options robots sont regroupées dans une seule balise meta
     * @return void
     */
    public function testIndexMetaRobots(): void
    {
        $this->createUser();
        $this->setSystemOption(SystemOption::ROBOTS_NOINDEX, true);
        $this->setSystemOption(SystemOption::ROBOTS_NOFOLLOW, true);

        $crawler = $this->client->request(
            'GET',
            $this->router->generate('front_index_2', ['locale' => 'fr', 'category' => null, 'slug' => null]),
        );
        $robots = $crawler->filter('meta[name="robots"]');
        $this->assertCount(1, $robots);
        $this->assertEquals('noindex, nofollow', $robots->attr('content'));
    }

    /**
     * Sitemap au format XML
     * @return void
     */
    public function testSitemap(): void
    {
        $this->createPageAllDataDefault();
        $this->client->request('GET', $this->router->generate('front_sitemap'));
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/xml; charset=UTF-8');

        $content = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString('<urlset', $content);
        $this->assertStringNotContainsString('http://localhosthttp', $content);
    }

    /**
     * Thème sur l'API v2 : props communes, sans utilisateur ni prévisualisation pour un visiteur
     * @return void
     */
    public function testIndexApiV2Theme(): void
    {
        $this->createUser();
        $this->setTheme(Template::NATHEO_BASE);

        $crawler = $this->client->request(
            'GET',
            $this->router->generate('front_index_2', ['locale' => 'en', 'category' => null, 'slug' => null]),
        );
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Front/NatheoBase/App', (string) $this->client->getResponse()->getContent());

        $props = $this->getVueProps($crawler);
        $this->assertEquals($this->container->getParameter('app.api_v2.prefix'), $props['urls']['api']);
        $this->assertEquals('/fr/', $props['urls']['home']['fr']);
        $this->assertEquals('en', $props['datas']['locale']);
        $this->assertEquals(['fr', 'en', 'es'], $props['datas']['locales']);
        $this->assertEquals('front-token-test', $props['datas']['apiToken']);
        $this->assertEquals('', $props['datas']['userToken']);
        $this->assertNull($props['datas']['user']);
        $this->assertNull($props['datas']['preview']);
        $this->assertArrayNotHasKey('apiPageFind', $props['urls']);
    }

    /**
     * Thème StormFront : composant racine du thème et son entrée Vite, avec les props communes
     * @return void
     */
    public function testIndexStormFront(): void
    {
        $this->createUser();
        $this->setTheme(Template::NATHEO_STORM);

        $crawler = $this->client->request('GET', $this->homeUrl());
        $this->assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString('Front/StormFront/App', $content);
        $this->assertStringContainsString('front_natheo_storm', $content);
        $this->assertSelectorExists('html[data-front-theme="natheo_storm"]');

        $props = $this->getVueProps($crawler);
        $this->assertEquals('front-token-test', $props['datas']['apiToken']);
        $this->assertStringContainsString(
            (string) $this->container->getParameter('app.natheo_storm.version'),
            $props['translate']['footer']['templateVersion'],
        );
    }

    /**
     * Thème StormFront, site fermé : sa page de maintenance en 503
     * @return void
     */
    public function testIndexStormFrontCloseSite(): void
    {
        $this->createUser();
        $this->setTheme(Template::NATHEO_STORM);
        $this->setSystemOption(SystemOption::SITE_OPEN, false);

        $this->client->request('GET', $this->homeUrl());
        $this->assertResponseStatusCodeSame(503);
        $this->assertSelectorExists('html[data-front-theme="natheo_storm"]');
        $this->assertSelectorExists('body.bg-rail');
        $this->assertSelectorTextContains(
            'h1',
            $this->translator->trans('front_error.closed_site.block_title', domain: 'front_error'),
        );
    }

    /**
     * Lien « Modifier cette page » : seulement pour un utilisateur qui peut modifier la page affichée
     * @return void
     */
    public function testIndexApiV2ThemeEditLink(): void
    {
        $owner = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $other = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $page = $this->createPageAllDataDefault($owner);
        $this->setTheme(Template::NATHEO_BASE);
        $url = $this->pageUrl($page);
        $editUrl = $this->router->generate('admin_app', ['_locale' => 'fr', 'path' => 'pages/' . $page->getId()]);

        $this->client->loginUser($owner, 'admin');
        $props = $this->getVueProps($this->client->request('GET', $url));
        $this->assertEquals($editUrl, $props['datas']['user']['editUrl']);
        $this->assertEquals($owner->getLogin(), $props['datas']['user']['login']);

        $this->client->loginUser($other, 'admin');
        $props = $this->getVueProps($this->client->request('GET', $url));
        $this->assertNull($props['datas']['user']['editUrl']);
    }

    /**
     * Prévisualisation : brouillon d'une page publiée sur demande, page non publiée directement,
     * uniquement pour un utilisateur qui peut la modifier
     * @return void
     */
    public function testIndexApiV2ThemePreview(): void
    {
        $owner = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $other = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $page = $this->createPageAllDataDefault($owner);
        $unpublished = $this->createPageAllDataDefault($owner);
        $this->persistAndFlush($unpublished->setStatus(PageStatus::DRAFT->value));
        $this->createPageDraft($page);
        $carousel = $this->createCarousel($owner, 'Vues', [$this->createMedia()]);
        $block = $this->createPageContent($unpublished, ['type' => PageContentType::TEXT->value]);
        $this->createPageContentTranslation($block, [
            'locale' => 'fr',
            'text' => '[[carousel:' . $carousel->getId() . ']]',
        ]);
        $this->setTheme(Template::NATHEO_BASE);
        $url = $this->pageUrl($page);

        // Sans demande de prévisualisation ou sans droit : la page en ligne, servie par l'API
        $this->client->loginUser($owner, 'admin');
        $this->assertNull($this->getVueProps($this->client->request('GET', $url))['datas']['preview']);
        $this->client->loginUser($other, 'admin');
        $this->assertNull($this->getVueProps($this->client->request('GET', $url . '?preview=1'))['datas']['preview']);

        $this->client->loginUser($owner, 'admin');
        $preview = $this->getVueProps($this->client->request('GET', $url . '?preview=1'))['datas']['preview'];
        $this->assertEquals('Brouillon fr', $preview['page']['title']);
        $this->assertEquals($page->getId(), $preview['page']['id']);
        $this->assertEquals('/api/v2/pages/' . $page->getId(), $preview['page']['@id']);
        $this->assertEquals('one_block', $preview['page']['render']);
        $this->assertCount(1, $preview['page']['contents']);
        $this->assertEquals(-1, $preview['page']['contents'][0]['id']);
        $this->assertEquals('_:page_content-1', $preview['page']['contents'][0]['@id']);
        $this->assertEquals(-1, $preview['contents'][0]['id']);
        $this->assertEquals('text', $preview['contents'][0]['type']);
        $this->assertStringContainsString('Texte du brouillon', $preview['contents'][0]['content']['html']);
        $english = $page->getPageTranslationByLocale('en');
        $translations = array_column($preview['page']['translations'], null, 'locale');
        $this->assertEquals($english->getUrl(), $translations['en']['slug']);
        $this->assertEquals($english->getTitre(), $translations['en']['title']);

        $preview = $this->getVueProps($this->client->request('GET', $this->pageUrl($unpublished)))['datas']['preview'];
        $this->assertEquals($unpublished->getId(), $preview['page']['id']);
        $text = array_column($preview['contents'], 'content', 'id')[$block->getId()];
        $this->assertStringContainsString('data-carousel-id', $text['html']);
        $this->assertSame(['Vues'], array_column($text['carousels'], 'title'));
        $this->assertEquals(count($preview['page']['contents']), count($preview['contents']));

        // La page en ligne et ses blocs ne sont pas modifiés par la prévisualisation
        $this->em->clear();
        $pageOnline = $this->em->getRepository(Page::class)->find($page->getId());
        $this->assertNotEquals('Brouillon fr', $pageOnline->getPageTranslationByLocale('fr')->getTitre());
        $this->assertNotCount(1, $pageOnline->getPageContents());
    }

    /**
     * Scripts des options système à leur place pour chaque thème : fin du <head>, début et fin du <body>
     * @return void
     */
    public function testIndexFrontScripts(): void
    {
        $this->createUser();
        $this->setScripts();

        foreach (Template::cases() as $template) {
            $this->setTheme($template);
            $crawler = $this->client->request('GET', $this->homeUrl());
            $this->assertResponseIsSuccessful();

            $this->assertCount(1, $crawler->filter('head > script[data-test="top"]'), $template->value);
            $this->assertSame('top', $crawler->filter('head > *')->last()->attr('data-test'));
            $this->assertSame('start', $crawler->filter('body > *')->first()->attr('data-test'));
            $this->assertSame('end', $crawler->filter('body > *')->last()->attr('data-test'));
            $this->assertCount(0, $crawler->filter('template[data-consent-script]'));
            $this->assertNull($this->getVueProps($crawler)['datas']['consent']);
        }
    }

    /**
     * Options de script vides ou réduites à des blancs : aucune balise ajoutée, pas de bandeau même activé
     * @return void
     */
    public function testIndexFrontScriptsEmpty(): void
    {
        $this->createUser();
        $this->setSystemOption(SystemOption::CONSENT_ENABLED, true);
        $this->setSystemOption(SystemOption::SCRIPT_BODY_START, "\n  \n");

        $crawler = $this->client->request('GET', $this->homeUrl());
        $this->assertResponseIsSuccessful();
        $this->assertCount(0, $crawler->filter('body script'));
        $this->assertCount(0, $crawler->filter('template[data-consent-script]'));
        $this->assertNull($this->getVueProps($crawler)['datas']['consent']);
    }

    /**
     * Bandeau activé : scripts servis inertes dans un <template>, texte et libellés dans la langue de la page
     * @return void
     */
    public function testIndexConsent(): void
    {
        $this->createUser();
        $this->setScripts();
        $this->setSystemOption(SystemOption::CONSENT_ENABLED, true);
        $this->setSystemOption(SystemOption::CONSENT_TEXT, [
            'fr' => 'Texte FR',
            'en' => 'See the [legal notice](/en/page/legal-notice) <b>now</b>',
        ]);
        $this->setSystemOption(SystemOption::CONSENT_ACCEPT_LABEL, ['fr' => 'Oui', 'en' => 'Yes']);

        foreach (Template::cases() as $template) {
            $this->setTheme($template);
            $crawler = $this->client->request('GET', $this->homeUrl('en'));
            $this->assertResponseIsSuccessful();
            $content = (string) $this->client->getResponse()->getContent();

            foreach (['top', 'start', 'end'] as $script) {
                $this->assertStringContainsString(
                    '<template data-consent-script><script data-test="' . $script . '">',
                    $content,
                    $template->value,
                );
            }
            $this->assertCount(3, $crawler->filter('template[data-consent-script]'));

            $consent = $this->getVueProps($crawler)['datas']['consent'];
            $this->assertStringContainsString('<a href="/en/page/legal-notice">legal notice</a>', $consent['text']);
            $this->assertStringContainsString('&lt;b&gt;', $consent['text']);
            $this->assertSame('Yes', $consent['accept']);
            $this->assertSame('', $consent['refuse']);
            $this->assertNull($consent['resetAt']);
        }

        $this->setSystemOption(SystemOption::CONSENT_RESET_AT, '2026-11-15T10:00:00+00:00');
        $consent = $this->getVueProps($this->client->request('GET', $this->homeUrl()))['datas']['consent'];
        $this->assertSame('2026-11-15T10:00:00+00:00', $consent['resetAt']);
    }

    /**
     * Métas SEO de la page affichée, présentes une seule fois quand le slug est commun à toutes les langues
     * @return void
     */
    public function testIndexMetaSeo(): void
    {
        $page = $this->createPage(customData: ['disabled' => false]);
        $meta = $this->createPageMeta($page, ['name' => 'description']);
        foreach ($this->locales as $locale) {
            $this->createPageTranslation($page, ['locale' => $locale, 'url' => 'slug-commun']);
            $this->createPageMetaTranslation($meta, ['locale' => $locale, 'value' => 'Description ' . $locale]);
        }

        foreach ($this->locales as $locale) {
            $crawler = $this->client->request('GET', '/' . $locale . '/page/slug-commun');
            $this->assertResponseIsSuccessful();
            $metas = $crawler->filter('meta[name="description"]');
            $this->assertCount(1, $metas);
            $this->assertSame('Description ' . $locale, $metas->attr('content'));
        }
    }

    /**
     * Métas SEO de la page d'accueil publiée, sans slug dans l'adresse
     * @return void
     */
    public function testIndexMetaSeoLandingPage(): void
    {
        $page = $this->createPage(customData: ['disabled' => false, 'landingPage' => true]);
        $meta = $this->createPageMeta($page, ['name' => 'description']);
        foreach ($this->locales as $locale) {
            $this->createPageTranslation($page, ['locale' => $locale]);
            $this->createPageMetaTranslation($meta, ['locale' => $locale, 'value' => 'Accueil ' . $locale]);
        }

        foreach ($this->locales as $locale) {
            $crawler = $this->client->request('GET', $this->homeUrl($locale));
            $this->assertResponseIsSuccessful();
            $metas = $crawler->filter('meta[name="description"]');
            $this->assertCount(1, $metas);
            $this->assertSame('Accueil ' . $locale, $metas->attr('content'));
        }
    }

    /**
     * Slug inconnu : 404 dans chaque langue et chaque thème, avec l'affichage du thème
     * @return void
     */
    public function testIndexUnknownSlug(): void
    {
        $this->createPageAllDataDefault();

        foreach (Template::cases() as $template) {
            $this->setTheme($template);
            foreach ($this->locales as $locale) {
                foreach (['page', 'blog'] as $category) {
                    $crawler = $this->client->request('GET', '/' . $locale . '/' . $category . '/slug-inconnu');
                    $this->assertResponseStatusCodeSame(404);
                    $this->assertSelectorExists('html[data-front-theme="' . $template->value . '"]');
                    $props = $this->decodeVueProps($crawler);
                    $this->assertSame('slug-inconnu', $props['datas']['slug']);
                    $this->assertNull($props['datas']['preview']);
                }
            }
        }
    }

    /**
     * Page non publiée ou désactivée : 404 sans ses métas, sauf la page non publiée pour qui peut la modifier
     * @return void
     */
    public function testIndexHiddenPage(): void
    {
        $owner = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $other = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $draft = $this->createPageAllDataDefault($owner);
        $this->persistAndFlush($draft->setStatus(PageStatus::DRAFT->value));
        $archived = $this->createPageAllDataDefault($owner);
        $this->persistAndFlush($archived->setStatus(PageStatus::ARCHIVED->value));
        $disabled = $this->createPageAllDataDefault($owner);
        $this->persistAndFlush($disabled->setDisabled(true));

        foreach ([$draft, $archived, $disabled] as $page) {
            $crawler = $this->client->request('GET', $this->pageUrl($page));
            $this->assertResponseStatusCodeSame(404);
            $name = $page->getPageMetas()->first()->getName();
            $this->assertNotContains($name, $crawler->filter('meta[name]')->extract(['name']));
        }

        $this->client->loginUser($other, 'admin');
        $this->client->request('GET', $this->pageUrl($draft));
        $this->assertResponseStatusCodeSame(404);

        $this->client->loginUser($owner, 'admin');
        $crawler = $this->client->request('GET', $this->pageUrl($draft));
        $this->assertResponseStatusCodeSame(200);
        $this->assertNotNull($this->getVueProps($crawler)['datas']['preview']);
        $this->client->request('GET', $this->pageUrl($disabled));
        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * Page publiée : 200, y compris avec son slug d'une autre langue
     * @return void
     */
    public function testIndexPublishedPage(): void
    {
        $page = $this->createPageAllDataDefault();
        $this->client->request('GET', $this->pageUrl($page));
        $this->assertResponseStatusCodeSame(200);

        $this->client->request('GET', '/fr/page/' . $page->getPageTranslationByLocale('en')->getUrl());
        $this->assertResponseStatusCodeSame(200);
    }

    /**
     * Édition depuis le site : page en cours d'édition, sans script ni bandeau, pour qui peut la modifier
     * @return void
     */
    public function testIndexEdit(): void
    {
        $owner = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $other = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $page = $this->createPageAllDataDefault($owner);
        $this->createApiToken(['token' => TokenHasher::hash('front-token-test'), 'disabled' => false]);
        $this->setScripts();
        $this->setSystemOption(SystemOption::CONSENT_ENABLED, true);
        $url = $this->pageUrl($page);

        $this->client->request('GET', '/fr/session-token');
        $this->assertResponseStatusCodeSame(403);
        $datas = $this->getVueProps($this->client->request('GET', $url . '?edit=1'))['datas'];
        $this->assertSame([null, null], [$datas['edit'], $datas['preview']]);
        $this->client->loginUser($other, 'admin');
        $this->assertNull($this->getVueProps($this->client->request('GET', $url . '?edit=1'))['datas']['edit']);

        $this->client->loginUser($owner, 'admin');
        $this->assertNull($this->getVueProps($this->client->request('GET', $url))['datas']['edit']);
        $datas = $this->getVueProps($this->client->request('GET', $url . '?edit=1'))['datas'];
        $this->assertSame($page->getId(), $datas['edit']['page']);
        $this->assertSame('nh-prose', $datas['edit']['textClass']);
        $this->assertSame($page->getPageTranslationByLocale('fr')->getTitre(), $datas['preview']['page']['title']);
        $this->assertNull($datas['consent']);
        $this->assertStringNotContainsString('data-test=', (string) $this->client->getResponse()->getContent());

        $this->client->request('GET', $datas['edit']['tokenUrl']);
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString(
            'no-store',
            (string) $this->client->getResponse()->headers->get('Cache-Control'),
        );
        $this->assertEquals(
            ['accessToken' => $datas['userToken'], 'expiresAt' => $datas['edit']['expiresAt']],
            json_decode((string) $this->client->getResponse()->getContent(), true),
        );

        $this->createPageDraft($this->em->getRepository(Page::class)->find($page->getId()));
        $datas = $this->getVueProps($this->client->request('GET', $url . '?edit=1'))['datas'];
        $this->assertSame('Brouillon fr', $datas['preview']['page']['title']);
    }

    /**
     * Prévisualisation d'un brouillon : aucun script injecté, pas de bandeau
     * @return void
     */
    public function testIndexPreviewWithoutScripts(): void
    {
        $owner = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $page = $this->createPageAllDataDefault($owner);
        $this->createPageDraft($page);
        $this->setScripts();
        $this->setSystemOption(SystemOption::CONSENT_ENABLED, true);

        $this->client->loginUser($owner, 'admin');
        $crawler = $this->client->request('GET', $this->pageUrl($page) . '?preview=1');
        $props = $this->getVueProps($crawler);
        $this->assertNotNull($props['datas']['preview']);
        $this->assertNull($props['datas']['consent']);
        $this->assertStringNotContainsString('data-test=', (string) $this->client->getResponse()->getContent());

        $this->client->request('GET', $this->pageUrl($page));
        $this->assertStringContainsString('data-test="top"', (string) $this->client->getResponse()->getContent());
    }

    /**
     * Renseigne les trois options de script, chacune repérable par son attribut data-test
     * @return void
     */
    private function setScripts(): void
    {
        $this->setSystemOption(SystemOption::SCRIPT_HEAD, '<script data-test="top">var top = 1;</script>');
        $this->setSystemOption(SystemOption::SCRIPT_BODY_START, '<script data-test="start">var start = 1;</script>');
        $this->setSystemOption(SystemOption::SCRIPT_BODY_END, '<script data-test="end">var end = 1;</script>');
    }

    /**
     * URL de l'accueil dans une langue
     * @param string $locale
     * @return string
     */
    private function homeUrl(string $locale = 'fr'): string
    {
        return $this->router->generate('front_index_2', ['locale' => $locale, 'category' => null, 'slug' => null]);
    }

    /**
     * Active un thème du site public
     * @param Template $template
     * @return void
     */
    private function setTheme(Template $template): void
    {
        $this->setSystemOption(SystemOption::SITE_THEME, $template->value);
    }

    /**
     * Props passées au composant Vue racine du thème
     * @param Crawler $crawler
     * @return array
     */
    private function getVueProps(Crawler $crawler): array
    {
        $this->assertResponseIsSuccessful();
        return $this->decodeVueProps($crawler);
    }

    /**
     * Props du composant Vue racine, quel que soit le statut de la réponse
     * @param Crawler $crawler
     * @return array
     */
    private function decodeVueProps(Crawler $crawler): array
    {
        return json_decode(
            (string) $crawler
                ->filter('[data-symfony--ux-vue--vue-props-value]')
                ->attr('data-symfony--ux-vue--vue-props-value'),
            true,
        );
    }

    /**
     * URL publique d'une page en français
     * @param Page $page
     * @return string
     */
    private function pageUrl(Page $page): string
    {
        return $this->router->generate('front_index_2', [
            'locale' => 'fr',
            'category' => PageCategory::from($page->getCategory())->getSlug(),
            'slug' => $page->getPageTranslationByLocale('fr')->getUrl(),
        ]);
    }

    /**
     * Route publique : chaque catégorie de PageCategory est acceptée, une catégorie inconnue ne l'est pas
     * @return void
     */
    public function testIndexCategoryRequirement(): void
    {
        $router = $this->container->get('router');
        foreach (PageCategory::getSlugs() as $slug) {
            $this->assertSame('front_index_2', $router->match('/fr/' . $slug . '/slug')['_route'], $slug);
        }

        $this->client->request('GET', '/fr/inconnue/slug');
        $this->assertResponseStatusCodeSame(404);
    }
}
