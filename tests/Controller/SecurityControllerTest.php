<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.1
 * Pages d'authentification
 */

namespace App\Tests\Controller;

use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Admin\System\User\UserDataService;
use App\Tests\AppWebTestCase;
use App\Enum\Admin\System\User\UserDataKey;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

class SecurityControllerTest extends AppWebTestCase
{
    /**
     * Page de connexion : données de l'écran
     * @return void
     */
    public function testLogin(): void
    {
        $user = $this->createUser();

        $this->client->request('GET', $this->router->generate('auth_user_login', ['password' => 'changed']));
        $this->assertResponseIsSuccessful();
        $this->assertThemeInitBeforeStylesheets();
        $this->assertStringContainsString(
            "'nonce-",
            (string) $this->client->getResponse()->headers->get('Content-Security-Policy'),
        );
        $bootstrap = $this->getAuthBootstrap();
        $this->assertSame('login', $bootstrap['screen']);
        $this->assertSame($this->router->generate('front_no_local'), $bootstrap['site']['url']);
        $this->assertTrue($bootstrap['login']['passwordChanged']);
        $this->assertNull($bootstrap['login']['connectedAs']);
        $this->assertArrayHasKey('admin_auth.login.title', $bootstrap['messages']['admin_auth']);

        $this->client->request(
            'POST',
            $this->router->generate('auth_user_login'),
            [
                'email' => $user->getEmail(),
                'password' => 'bad-password',
                '_csrf_token' => $bootstrap['login']['csrfToken'],
            ],
            server: ['REMOTE_ADDR' => self::getFaker()->unique()->ipv4()],
        );
        $this->client->followRedirect();
        $bootstrap = $this->getAuthBootstrap();
        $this->assertSame($user->getEmail(), $bootstrap['login']['lastUsername']);
        $this->assertSame(
            $this->translator->trans('admin_auth.login.error_credentials', domain: 'admin_auth'),
            $bootstrap['login']['error'],
        );

        $this->client->loginUser($user, 'admin');
        $this->client->request('GET', $this->router->generate('auth_user_login'));
        $this->assertSame($user->getLogin(), $this->getAuthBootstrap()['login']['connectedAs']);
    }

    /**
     * Adresse du site renseignée : logo et lien « Accueil » vers cette adresse
     * @return void
     */
    public function testLoginSiteAddress(): void
    {
        $this->setSystemOption(SystemOption::SITE_ADDRESS, 'https://www.example.org');
        $this->client->request('GET', $this->router->generate('auth_user_login'));

        $this->assertSame('https://www.example.org', $this->getAuthBootstrap()['site']['url']);
    }

    /**
     * Connexion limitée à 5 tentatives par identifiant et IP, sans effet sur une autre IP
     * @return void
     */
    public function testLoginThrottling(): void
    {
        $this->createUser();
        $email = self::getFaker()->email();
        [$ip, $otherIp] = [self::getFaker()->unique()->ipv4(), self::getFaker()->unique()->ipv4()];
        $login = function (string $ip) use ($email): mixed {
            $this->client->request(
                'POST',
                $this->router->generate('auth_user_login'),
                ['email' => $email, 'password' => 'bad-password'],
                server: ['REMOTE_ADDR' => $ip],
            );
            return $this->client->getRequest()->getSession()->get(SecurityRequestAttributes::AUTHENTICATION_ERROR);
        };

        for ($i = 0; $i < 5; $i++) {
            $this->assertNotInstanceOf(TooManyLoginAttemptsAuthenticationException::class, $login($ip));
        }
        $this->assertInstanceOf(TooManyLoginAttemptsAuthenticationException::class, $login($ip));
        $this->client->followRedirect();
        $this->assertSame(15, $this->getAuthBootstrap()['login']['throttled']);
        $this->assertNotInstanceOf(TooManyLoginAttemptsAuthenticationException::class, $login($otherIp));
    }

    /**
     * Choix du mot de passe : lien inconnu en 404 avec l'écran du lien expiré, sinon données de l'écran
     * @return void
     */
    public function testChangePassword(): void
    {
        $this->client->request(
            'GET',
            $this->router->generate('auth_change_password_user', ['key' => self::getFaker()->text()]),
        );
        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('expired', $this->getAuthBootstrap()['screen']);
        $this->assertNull($this->getAuthBootstrap()['password']);

        $user = $this->createUser();
        $key = 'resetKeyTest';
        $this->createUserData($user, [
            'key' => UserDataKey::RESET_PASSWORD->value,
            'value' => UserDataService::hashResetPasswordKey($key),
        ]);

        $this->client->request('GET', $this->router->generate('auth_change_password_user', ['key' => $key]));
        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Referrer-Policy', 'no-referrer');
        $bootstrap = $this->getAuthBootstrap();
        $this->assertSame('password', $bootstrap['screen']);
        $this->assertSame(['key' => $key, 'login' => $user->getLogin(), 'isNew' => false], $bootstrap['password']);

        $this->client->request('GET', $this->router->generate('auth_change_new_password_user', ['key' => $key]));
        $this->assertTrue($this->getAuthBootstrap()['password']['isNew']);
    }

    /**
     * Mot de passe oublié : page seule, la demande passe par l'API
     * @return void
     */
    public function testResetPassword(): void
    {
        $this->client->request('GET', $this->router->generate('auth_reset_password_user'));
        $this->assertResponseIsSuccessful();
        $bootstrap = $this->getAuthBootstrap();
        $this->assertSame('forgot', $bootstrap['screen']);
        $this->assertSame('/api/v2', $bootstrap['api']);

        $this->client->request('POST', $this->router->generate('auth_reset_password_user'));
        $this->assertResponseStatusCodeSame(405);
    }

    /**
     * Données de démarrage de la page d'authentification affichée
     * @return array<string, mixed>
     */
    private function getAuthBootstrap(): array
    {
        return json_decode(
            $this->client->getCrawler()->filter('#admin-auth-bootstrap')->text(),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
    }
}
