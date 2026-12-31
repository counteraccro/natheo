<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.3
 * Tests de la page de l'application Vue du back-office et du renouvellement de son access token
 */

namespace App\Tests\Controller\Admin;

use App\Entity\Admin\System\OptionUser as OptionUserEntity;
use App\Entity\Admin\System\User;
use App\Enum\Admin\AdminTemplate;
use App\Enum\Front\Template;
use App\Enum\Admin\System\Option\SystemOption;
use App\Enum\Admin\System\Option\UserOption;
use App\Service\Api\System\User\UserSessionService;
use App\Tests\AppWebTestCase;

class AdminAppControllerTest extends AppWebTestCase
{
    /**
     * En-têtes d'une navigation du navigateur
     * @var array<string, string>
     */
    private const array HTML = ['HTTP_ACCEPT' => 'text/html,application/xhtml+xml,*/*;q=0.8'];

    /**
     * Sans session : renvoi vers la connexion
     * @return void
     */
    public function testIndexRequiresLogin(): void
    {
        $this->client->request('GET', '/admin/fr/inconnu', server: self::HTML);
        $this->assertResponseRedirects();
        $this->assertStringContainsString('login', (string) $this->client->getResponse()->headers->get('Location'));
    }

    /**
     * Racine du back-office : renvoi vers le tableau de bord
     * @return void
     */
    public function testIndexRootRedirectsToDashboard(): void
    {
        $this->loginContributeur();
        $this->client->request('GET', '/admin/fr/', server: self::HTML);
        $this->assertResponseRedirects($this->router->generate('admin_app', ['path' => 'dashboard']));
    }

    /**
     * Adresse inconnue : page de l'application, sans cache, avec sa CSP et son nonce, et données de démarrage
     * @return void
     */
    public function testIndex(): void
    {
        $user = $this->loginContributeur(['firstname' => 'Ada', 'lastname' => 'Lovelace']);
        $this->client->request('GET', '/admin/fr/inconnu/page', server: self::HTML);

        $this->assertResponseIsSuccessful();
        $this->assertThemeInitBeforeStylesheets();
        $response = $this->client->getResponse();
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-([A-Za-z0-9+\\/=]+)'/", $csp);
        $this->assertMatchesRegularExpression("/style-src 'self' ('nonce-[A-Za-z0-9+\\/=]+'|'unsafe-inline')/", $csp);
        $this->assertStringContainsString("img-src 'self' data: https:", $csp);
        $this->assertStringContainsString("media-src 'self' https:", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        preg_match("/'nonce-([^']+)'/", $csp, $nonce);
        $this->assertSame($nonce[1], $this->client->getCrawler()->filter('script#theme-init')->attr('nonce'));

        $bootstrap = $this->getBootstrap();
        $this->assertSame('fr', $bootstrap['locale']);
        $this->assertSame('fr', $bootstrap['defaultLocale']);
        $this->assertSame('/admin/fr/', $bootstrap['basePath']);
        $this->assertSame('/api/v2', $bootstrap['api']['prefix']);
        $this->assertSame($this->router->generate('admin_app_token'), $bootstrap['api']['tokenUrl']);
        $this->assertSame(
            ['id' => $user->getId(), 'name' => 'Ada Lovelace', 'initials' => 'AL'],
            [
                'id' => $bootstrap['user']['id'],
                'name' => $bootstrap['user']['name'],
                'initials' => $bootstrap['user']['initials'],
            ],
        );
        $this->assertEqualsCanonicalizing(['ROLE_CONTRIBUTEUR', 'ROLE_USER'], $bootstrap['user']['roles']);
        $this->assertSame('Contributeur', $bootstrap['user']['role']);
        $this->assertNull($bootstrap['user']['impersonating']);
        $this->assertSame($this->router->generate('front_no_local'), $bootstrap['site']['url']);
        $this->assertNull($bootstrap['urls']['impersonationExit']);
        $this->assertSame(
            $this->router->generate('admin_app', ['path' => 'dashboard']),
            $bootstrap['urls']['dashboard'],
        );
        $this->assertIsBool($bootstrap['options']['notifications']);
        $this->assertIsInt($bootstrap['options']['itemsPerPage']);
        $this->assertIsBool($bootstrap['options']['openComment']);
        $this->assertIsBool($bootstrap['options']['pageValidation']);
        $this->assertIsBool($bootstrap['options']['commentWaitValidation']);
        $this->assertSame('/admin/fr/pages/0', $bootstrap['urls']['pageEdit']);
        $this->assertNull($bootstrap['urls']['impersonate']);
        $this->assertNull($bootstrap['urls']['swaggerUi']);
        $this->assertNull($bootstrap['urls']['apiDocs']);
        $this->assertFalse($bootstrap['user']['founder']);
        $this->assertContains($bootstrap['options']['userDeletion'], ['anonymize', 'delete', null]);
        $this->assertContains('png', $bootstrap['options']['media']['extensions']);
        $this->assertSame(['mp4', 'webm'], $bootstrap['options']['media']['videoExtensions']);
        $this->assertLessThanOrEqual(20 * 1024 * 1024, $bootstrap['options']['media']['maxSize']);
        $this->assertIsInt($bootstrap['options']['media']['videoMaxSize']);
        $this->assertSame(0, $bootstrap['notifications']['unread']);
        $this->assertIsInt($bootstrap['notifications']['purgeDays']);
        $this->assertSame(['admin_ui', 'admin_app'], array_keys($bootstrap['messages']));
        $this->assertArrayHasKey('admin_ui.dialog.close', $bootstrap['messages']['admin_ui']);
        $this->assertNull($bootstrap['debug']);

        $session = $this->container
            ->get(UserSessionService::class)
            ->findByAccessToken($bootstrap['api']['accessToken']);
        $this->assertSame($user->getId(), $session?->getUser()->getId());
        $this->assertTrue($session->getApiToken()->isInternal());
        $this->assertSame(
            $session->getAccessTokenExpiresAt()->format(\DateTimeInterface::ATOM),
            $bootstrap['api']['expiresAt'],
        );
    }

    /**
     * Adresse de l'avatar, à la racine du domaine puis dans un sous-dossier
     * @return void
     */
    public function testIndexAvatar(): void
    {
        $this->loginContributeur(['avatar' => 'ada.png']);
        $this->client->request('GET', '/admin/fr/dashboard', server: self::HTML);
        $this->assertSame('/uploads/avatars/ada.png', $this->getBootstrap()['user']['avatar']);

        $server = [...self::HTML, 'SCRIPT_NAME' => '/natheo/index.php', 'SCRIPT_FILENAME' => '/var/www/index.php'];
        $this->client->request('GET', '/natheo/admin/fr/dashboard', server: $server);
        $this->assertSame('/natheo/uploads/avatars/ada.png', $this->getBootstrap()['user']['avatar']);
    }

    /**
     * Fondateur : adresse d'usurpation par identifiant, mode de suppression des comptes selon les options
     * @return void
     */
    public function testIndexFounder(): void
    {
        $founder = $this->createUserFounder(['disabled' => false, 'anonymous' => false]);
        $this->setSystemOption(SystemOption::DATA_DELETION, true);
        $this->setSystemOption(SystemOption::USER_DELETION_ANONYMIZE, true);
        $this->setSystemOption(SystemOption::API_OPEN, true);
        $this->client->loginUser($founder, 'admin');
        $this->client->request('GET', '/admin/fr/dashboard', server: self::HTML);

        $bootstrap = $this->getBootstrap();
        $this->assertTrue($bootstrap['user']['founder']);
        $this->assertSame('anonymize', $bootstrap['options']['userDeletion']);
        $this->assertSame($this->router->generate('admin_user_switch', ['id' => 0]), $bootstrap['urls']['impersonate']);
        $this->assertSame('/bundles/apiplatform/swagger-ui/', $bootstrap['urls']['swaggerUi']);
        $this->assertSame('/api/v2/docs', $bootstrap['urls']['apiDocs']);
    }

    /**
     * API fermée : pas de lien vers la documentation publique, qui répond 404
     * @return void
     */
    public function testIndexApiClosed(): void
    {
        $this->setSystemOption(SystemOption::API_OPEN, false);
        $this->client->loginUser($this->createUserFounder(['disabled' => false, 'anonymous' => false]), 'admin');
        $this->client->request('GET', '/admin/fr/dashboard', server: self::HTML);

        $bootstrap = $this->getBootstrap();
        $this->assertSame('/bundles/apiplatform/swagger-ui/', $bootstrap['urls']['swaggerUi']);
        $this->assertNull($bootstrap['urls']['apiDocs']);
    }

    /**
     * Adresse du site renseignée : lien « Voir le site » vers cette adresse
     * @return void
     */
    public function testIndexSiteAddress(): void
    {
        $this->setSystemOption(SystemOption::SITE_ADDRESS, 'https://www.example.org');
        $this->client->loginUser($this->createUserFounder(['disabled' => false, 'anonymous' => false]), 'admin');
        $this->client->request('GET', '/admin/fr/dashboard', server: self::HTML);

        $this->assertSame('https://www.example.org', $this->getBootstrap()['site']['url']);
    }

    /**
     * Appel AJAX ou autre méthode : réponse de Symfony, pas la page de l'application
     * @return void
     */
    public function testIndexIgnoresNonHtmlRequests(): void
    {
        $this->loginContributeur();
        $this->client->request('GET', '/admin/fr/inconnu', server: ['HTTP_ACCEPT' => 'application/json']);
        $this->assertResponseStatusCodeSame(404);
        $this->client->request('POST', '/admin/fr/inconnu', server: self::HTML);
        $this->assertResponseStatusCodeSame(404);
    }

    /**
     * Une page Twig existante reste servie par son contrôleur
     * @return void
     */
    public function testTwigRoutesTakePriority(): void
    {
        $this->client->loginUser($this->createUserAdmin(), 'admin');
        $this->client->request(
            'GET',
            $this->router->generate('admin_tag_preview', ['locale' => 'fr']),
            server: self::HTML,
        );
        $this->assertResponseIsSuccessful();
        $this->assertCount(0, $this->client->getCrawler()->filter('#admin-bootstrap'));
    }

    /**
     * Access token : réponse sans cache, même token tant qu'il reste valable, celui de la page
     * @return void
     */
    public function testToken(): void
    {
        $this->loginContributeur();
        $this->client->request('GET', '/admin/fr/inconnu', server: self::HTML);
        $pageToken = $this->getBootstrap()['api']['accessToken'];

        $this->client->request('GET', $this->router->generate('admin_app_token'));
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString(
            'no-store',
            (string) $this->client->getResponse()->headers->get('Cache-Control'),
        );
        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        $this->assertSame(['accessToken', 'expiresAt'], array_keys($data));
        $this->assertSame($pageToken, $data['accessToken']);
    }

    /**
     * Usurpation : la page ouvre la session de l'utilisateur usurpé, avec l'utilisateur d'origine
     * @return void
     */
    public function testIndexDuringImpersonation(): void
    {
        $superAdmin = $this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]);
        $target = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        $this->client->loginUser($superAdmin, 'admin');

        $this->client->request(
            'GET',
            '/admin/fr/inconnu?_switch_user=' . urlencode((string) $target->getEmail()),
            server: self::HTML,
        );
        $this->client->request('GET', '/admin/fr/inconnu', server: self::HTML);
        $this->assertResponseIsSuccessful();

        $bootstrap = $this->getBootstrap();
        $this->assertSame($target->getId(), $bootstrap['user']['id']);
        $this->assertNotNull($bootstrap['user']['impersonating']);
        $this->assertStringContainsString('_switch_user=_exit', (string) $bootstrap['urls']['impersonationExit']);

        $session = $this->container
            ->get(UserSessionService::class)
            ->findByAccessToken($bootstrap['api']['accessToken']);
        $this->assertSame($target->getId(), $session?->getUser()->getId());
        $this->assertSame($superAdmin->getId(), $session->getImpersonator()?->getId());
    }

    /**
     * Thème de l'utilisateur lu en base, Natheo-Studio sans choix ou pour une valeur inconnue, et thèmes proposés
     * @return void
     */
    public function testIndexTheme(): void
    {
        $user = $this->loginContributeur();
        $this->client->request('GET', '/admin/fr/inconnu', server: self::HTML);
        $bootstrap = $this->getBootstrap();
        $this->assertSame(AdminTemplate::NATHEO_STUDIO->value, $bootstrap['theme']);
        $this->assertSame(
            [
                ['id' => 'natheo_studio', 'label' => 'Natheo-Studio'],
                ['id' => 'natheo_atelier', 'label' => 'Natheo-Atelier'],
            ],
            $bootstrap['themes'],
        );

        $user = $this->em->find(User::class, $user->getId());
        $option = $this->createOptionUser($user, [
            'key' => UserOption::ADMIN_THEME->value,
            'value' => AdminTemplate::NATHEO_ATELIER->value,
        ]);
        $this->client->request('GET', '/admin/fr/inconnu', server: self::HTML);
        $this->assertSame(AdminTemplate::NATHEO_ATELIER->value, $this->getBootstrap()['theme']);

        $option = $this->em->find(OptionUserEntity::class, $option->getId());
        $option->setValue('inconnu');
        $this->persistAndFlush($option);
        $this->client->request('GET', '/admin/fr/inconnu', server: self::HTML);
        $this->assertSame(AdminTemplate::NATHEO_STUDIO->value, $this->getBootstrap()['theme']);
    }

    /**
     * Thème actif du site, son nom, la classe et la feuille de son texte pour le rendu du site dans l'éditeur
     * @return void
     */
    public function testIndexSiteTheme(): void
    {
        $this->loginContributeur();
        $this->client->request('GET', '/admin/fr/inconnu', server: self::HTML);
        $theme = $this->getBootstrap()['site']['theme'];
        $this->assertSame('natheo_horizon', $theme['id']);
        $this->assertSame('Natheo-Horizon', $theme['label']);
        $this->assertSame('nh-prose', $theme['textClass']);
        $this->assertStringContainsString('front_natheo_horizon_content', (string) $theme['stylesheet']);
    }

    /**
     * Thème du site enregistré mais retiré : rendu du thème par défaut dans l'éditeur
     * @return void
     */
    public function testIndexSiteThemeUnknown(): void
    {
        $this->createOptionSystem(['key' => SystemOption::SITE_THEME->value, 'value' => 'inconnu']);

        $this->loginContributeur();
        $this->client->request('GET', '/admin/fr/inconnu', server: self::HTML);
        $this->assertSame(Template::NATHEO_HORIZON->value, $this->getBootstrap()['site']['theme']['id']);
    }

    /**
     * Connecte un contributeur avec ses options
     * @param array<string, mixed> $customData
     * @return User
     */
    private function loginContributeur(array $customData = []): User
    {
        $user = $this->createUserContributeur(['disabled' => false, 'anonymous' => false, ...$customData]);
        $this->client->loginUser($user, 'admin');
        return $user;
    }

    /**
     * Données de démarrage de la page affichée
     * @return array<string, mixed>
     */
    private function getBootstrap(): array
    {
        return json_decode(
            $this->client->getCrawler()->filter('script#admin-bootstrap')->text(),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
    }
}
