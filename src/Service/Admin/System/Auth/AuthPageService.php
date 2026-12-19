<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Données de démarrage des pages d'authentification : écran, textes, adresses, formulaire de connexion
 */

namespace App\Service\Admin\System\Auth;

use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Admin\AppAdminHandlerService;
use App\Service\Admin\AppAdminService;
use App\Service\Api\System\TranslationCatalogueService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;

class AuthPageService extends AppAdminService
{
    public const string SCREEN_LOGIN = 'login';

    public const string SCREEN_FORGOT = 'forgot';

    public const string SCREEN_PASSWORD = 'password';

    public const string SCREEN_EXPIRED = 'expired';

    /**
     * Domaines de traduction envoyés avec la page
     * @var string[]
     */
    public const array DOMAINS = ['admin_ui', 'admin_auth'];

    public function __construct(
        #[AutowireLocator(AppAdminHandlerService::HANDLERS)] ContainerInterface $handlers,
        private readonly TranslationCatalogueService $catalogueService,
    ) {
        parent::__construct($handlers);
    }

    /**
     * Page de connexion
     * @param string $locale
     * @param string $lastUsername email saisi à la dernière tentative
     * @param AuthenticationException|null $error erreur de la dernière tentative
     * @param bool $passwordChanged arrivée après le choix d'un mot de passe
     * @return array<string, mixed>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getLogin(
        string $locale,
        string $lastUsername,
        ?AuthenticationException $error,
        bool $passwordChanged,
    ): array {
        $user = $this->getSecurity()->getUser();
        $throttled = $error instanceof TooManyLoginAttemptsAuthenticationException;
        return $this->build(self::SCREEN_LOGIN, $locale, [
            'login' => [
                'csrfToken' => $this->getCsrfTokenManager()->getToken('authenticate')->getValue(),
                'lastUsername' => $lastUsername,
                'error' => $throttled ? null : $this->getErrorMessage($error),
                // Minutes avant une nouvelle tentative
                'throttled' => $throttled ? (int) ($error->getMessageData()['%minutes%'] ?? 1) : null,
                'passwordChanged' => $passwordChanged,
                'connectedAs' => $user instanceof User ? $user->getLogin() : null,
            ],
        ]);
    }

    /**
     * Page de demande d'un lien de choix du mot de passe
     * @param string $locale
     * @return array<string, mixed>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getForgot(string $locale): array
    {
        return $this->build(self::SCREEN_FORGOT, $locale);
    }

    /**
     * Page de choix du mot de passe, ou lien expiré sans utilisateur
     * @param string $locale
     * @param string $key clé du lien
     * @param User|null $user utilisateur de la clé, null si elle est inconnue ou expirée
     * @param bool $isNew premier mot de passe d'un compte créé par un administrateur
     * @return array<string, mixed>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getPassword(string $locale, string $key, ?User $user, bool $isNew): array
    {
        if ($user === null) {
            return $this->build(self::SCREEN_EXPIRED, $locale);
        }
        return $this->build(self::SCREEN_PASSWORD, $locale, [
            'password' => ['key' => $key, 'login' => $user->getLogin(), 'isNew' => $isNew],
        ]);
    }

    /**
     * @param string $screen
     * @param string $locale
     * @param array<string, mixed> $data données propres à l'écran
     * @return array<string, mixed>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function build(string $screen, string $locale, array $data = []): array
    {
        $router = $this->getRouter();
        $systemOptions = $this->getSystemOptions();
        $parameters = ['_locale' => $locale];
        return [
            'screen' => $screen,
            'locale' => $locale,
            'api' => $this->getParameterBag()->get('app.api_v2.prefix'),
            'site' => [
                'name' => $systemOptions->string(SystemOption::SITE_NAME),
                'url' => $router->generate('front_no_local'),
            ],
            'urls' => [
                'login' => $router->generate('auth_user_login', $parameters),
                'forgot' => $router->generate('auth_reset_password_user', $parameters),
                'logout' => $router->generate('auth_logout', $parameters),
            ],
            'resetLifetime' => (int) $systemOptions->string(SystemOption::PASSWORD_RESET_LIFETIME),
            'messages' => $this->getMessages($locale),
            'login' => null,
            'password' => null,
            ...$data,
        ];
    }

    /**
     * @param AuthenticationException|null $error
     * @return string|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getErrorMessage(?AuthenticationException $error): ?string
    {
        if ($error === null) {
            return null;
        }
        $translator = $this->getTranslator();
        if ($error instanceof BadCredentialsException) {
            return $translator->trans('admin_auth.login.error_credentials', domain: 'admin_auth');
        }
        return $translator->trans($error->getMessageKey(), $error->getMessageData(), 'security');
    }

    /**
     * Messages bruts des domaines de la page, en objet JSON même vides
     * @param string $locale
     * @return array<string, object>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getMessages(string $locale): array
    {
        $messages = [];
        foreach (self::DOMAINS as $domain) {
            $messages[$domain] = (object) $this->catalogueService->getMessages($domain, $locale);
        }
        return $messages;
    }
}
