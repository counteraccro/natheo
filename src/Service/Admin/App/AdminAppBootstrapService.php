<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.5
 * Données de démarrage de l'application Vue du back-office : session API, utilisateur, site, liens, options et textes
 */

namespace App\Service\Admin\App;

use App\Entity\Admin\System\User;
use App\Enum\Admin\AdminTemplate;
use App\Enum\Admin\Module\CoreModuleId;
use App\Enum\Admin\System\Option\SystemOption;
use App\Enum\Admin\System\Option\UserOption;
use App\Enum\Admin\System\User\Role;
use App\Enum\Front\Template;
use App\Service\Admin\AppAdminHandlerService;
use App\Service\Admin\AppAdminService;
use App\Service\Admin\Dev\DevInfoService;
use App\Service\Admin\Module\AdminMenuBuilder;
use App\Service\Api\Admin\System\User\ApiAdminUserService;
use App\Service\Api\Admin\Global\Notification\ApiAdminNotificationService;
use App\Service\Api\System\TranslationCatalogueService;
use App\Service\Api\System\User\UserSessionAccessToken;
use App\Service\Api\System\User\UserSessionService;
use App\Service\Global\Media\MediaUploadPolicy;
use App\Service\Global\User\AvatarUrl;
use Pentatrion\ViteBundle\Exception\EntrypointNotFoundException;
use Pentatrion\ViteBundle\Service\EntrypointsLookupCollection;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Asset\Packages;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\SwitchUserToken;
use Symfony\Component\Security\Core\Role\RoleHierarchyInterface;
use Symfony\Component\Security\Http\Impersonate\ImpersonateUrlGenerator;

class AdminAppBootstrapService extends AppAdminService
{
    /**
     * Domaines de traduction envoyés avec la page, pour le premier affichage
     * @var string[]
     */
    public const array DOMAINS = ['admin_ui', 'admin_app'];

    public function __construct(
        #[AutowireLocator(AppAdminHandlerService::HANDLERS)] ContainerInterface $handlers,
        private readonly UserSessionService $userSessionService,
        private readonly DevInfoService $devInfoService,
        private readonly TranslationCatalogueService $catalogueService,
        #[
            Autowire(service: 'security.impersonate_url_generator'),
        ]
        private readonly ImpersonateUrlGenerator $impersonateUrlGenerator,
        private readonly RoleHierarchyInterface $roleHierarchy,
        private readonly EntrypointsLookupCollection $entrypointsLookups,
        private readonly MediaUploadPolicy $mediaUploadPolicy,
        private readonly AdminMenuBuilder $menuBuilder,
        private readonly ApiAdminNotificationService $notificationService,
        private readonly ApiAdminUserService $adminUserService,
        private readonly Packages $packages,
    ) {
        parent::__construct($handlers);
    }

    /**
     * Données de démarrage pour l'utilisateur connecté
     * @param Request $request
     * @return array<string, mixed>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getBootstrap(Request $request): array
    {
        /** @var User $user */
        $user = $this->getSecurity()->getUser();
        $impersonator = $this->getImpersonator();
        $locale = $request->getLocale();
        $router = $this->getRouter();
        $systemOptions = $this->getSystemOptions();
        $parameters = ['_locale' => $locale];

        return [
            'api' => [
                'prefix' => $this->getParameterBag()->get('app.api_v2.prefix'),
                ...$this->formatAccessToken($this->getAccessToken($request)),
                'tokenUrl' => $router->generate('admin_app_token', $parameters),
            ],
            'locale' => $locale,
            'locales' => $this->getSupportedLocales(),
            'defaultLocale' => $systemOptions->defaultLanguage(),
            'basePath' => rtrim($router->generate('admin_app', $parameters), '/') . '/',
            'user' => [
                'id' => $user->getId(),
                'login' => $user->getLogin(),
                'name' => $this->getDisplayName($user),
                'initials' => $this->getInitials($user),
                'email' => $user->getEmail(),
                'avatar' => AvatarUrl::file(
                    $user->getAvatar(),
                    $this->getParameterBag()->get('app.path.avatar'),
                    $request->getBasePath(),
                ),
                'roles' => $this->roleHierarchy->getReachableRoleNames($user->getRoles()),
                'role' => $this->getRoleLabel($user->getRoles()),
                'impersonating' => $impersonator === null ? null : $this->getDisplayName($impersonator),
                'founder' => (bool) $user->isFounder(),
            ],
            'site' => [
                'name' => $systemOptions->string(SystemOption::SITE_NAME),
                'version' => $this->getParameterBag()->get('app.version'),
                'url' => $this->getPublicSiteUrl(),
                'theme' => $this->getSiteTheme(),
            ],
            'urls' => [
                'dashboard' => $router->generate('admin_app', [...$parameters, 'path' => 'dashboard']),
                'logout' => $router->generate('auth_logout', $parameters),
                'impersonationExit' =>
                    $impersonator === null
                        ? null
                        : $this->impersonateUrlGenerator->generateExitPath(
                            $router->generate('admin_app', [...$parameters, 'path' => 'dashboard']),
                        ),
                'pageEdit' => $this->menuBuilder->isModuleVisible(CoreModuleId::PAGE->value)
                    ? $router->generate('admin_app', [...$parameters, 'path' => 'pages/0'])
                    : null,
                'impersonate' => $this->menuBuilder->isModuleVisible(CoreModuleId::USER->value)
                    ? $router->generate('admin_user_switch', [...$parameters, 'id' => 0])
                    : null,
                'swaggerUi' => $this->menuBuilder->isModuleVisible(CoreModuleId::API_DOC->value)
                    ? $this->packages->getUrl('bundles/apiplatform/swagger-ui/')
                    : null,
                'apiDocs' =>
                    $this->menuBuilder->isModuleVisible(CoreModuleId::API_DOC->value) &&
                    $systemOptions->bool(SystemOption::API_OPEN)
                        ? $router->generate('api_doc')
                        : null,
            ],
            'options' => [
                'notifications' => $systemOptions->bool(SystemOption::NOTIFICATIONS_ENABLED),
                'confirmLeave' => $systemOptions->bool(SystemOption::CONFIRM_LEAVE_FORM),
                'itemsPerPage' => $this->getUserOptions()->int($user, UserOption::ITEMS_PER_PAGE),
                'openComment' => $systemOptions->bool(SystemOption::COMMENTS_OPEN),
                'commentWaitValidation' => $systemOptions->bool(SystemOption::COMMENT_MODERATION),
                'pageValidation' => $systemOptions->bool(SystemOption::PAGE_VALIDATION),
                'media' => $this->getMediaUpload(),
                'carouselFolder' => $this->getTranslator()->trans(
                    'carousel.images.folder',
                    domain: 'carousel',
                    locale: $systemOptions->defaultLanguage(),
                ),
                'userDeletion' => $this->adminUserService->getDeletionMode(),
            ],
            'notifications' => [
                'unread' => $this->notificationService->countUnread($user),
                'purgeDays' => $this->notificationService->getPurgeDays(),
            ],
            'theme' => $this->getTheme()->value,
            'themes' => $this->getThemes(),
            'messages' => $this->getMessages($locale),
            'debug' => $this->getDebug(),
        ];
    }

    /**
     * Fichiers acceptés par la médiathèque et tailles maximales, bornées par la configuration de PHP
     * @return array{extensions: string[], videoExtensions: string[], maxSize: int, videoMaxSize: int}
     */
    private function getMediaUpload(): array
    {
        $extensions = array_keys(MediaUploadPolicy::MIME_TYPES_BY_EXTENSION);
        return [
            'extensions' => $extensions,
            'videoExtensions' => array_values(
                array_filter($extensions, fn(string $extension) => $this->mediaUploadPolicy->isVideo($extension)),
            ),
            'maxSize' => $this->mediaUploadPolicy->maxSize(false),
            'videoMaxSize' => $this->mediaUploadPolicy->maxSize(true),
        ];
    }

    /**
     * Access token de la session API du back-office, renouvelé ou ouvert si besoin
     * @param Request $request
     * @return UserSessionAccessToken
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getAccessToken(Request $request): UserSessionAccessToken
    {
        /** @var User $user */
        $user = $this->getSecurity()->getUser();
        return $this->userSessionService->getBackOfficeAccessToken(
            $user,
            $this->getImpersonator(),
            $request->getSession(),
            $request->headers->get('User-Agent'),
            $request->getClientIp(),
        );
    }

    /**
     * Access token au format de la réponse JSON
     * @param UserSessionAccessToken $accessToken
     * @return array{accessToken: string, expiresAt: string}
     */
    public function formatAccessToken(UserSessionAccessToken $accessToken): array
    {
        return [
            'accessToken' => $accessToken->token,
            'expiresAt' => $accessToken->expiresAt->format(\DateTimeInterface::ATOM),
        ];
    }

    /**
     * Thème du back-office de l'utilisateur
     * @return AdminTemplate
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getTheme(): AdminTemplate
    {
        /** @var User $user */
        $user = $this->getSecurity()->getUser();
        return AdminTemplate::fromValueOrDefault($this->getUserOptions()->string($user, UserOption::ADMIN_THEME));
    }

    /**
     * Thème actif du site : nom, classe et feuille de son texte (rendu du site dans l'éditeur), null s'il est inconnu
     * @return array{id: string, label: string, textClass: string, stylesheet: ?string}|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getSiteTheme(): ?array
    {
        $template = Template::tryFrom($this->getSystemOptions()->string(SystemOption::SITE_THEME));
        if ($template === null) {
            return null;
        }

        return [
            'id' => $template->value,
            'label' => $template->getLabel(),
            'textClass' => $template->getTextClass(),
            'stylesheet' => $this->getSiteThemeStylesheet($template),
        ];
    }

    /**
     * Feuille de texte d'un thème du site (entrée Vite front_<thème>_content), null s'il n'en a pas
     * @param Template $template
     * @return string|null
     */
    private function getSiteThemeStylesheet(Template $template): ?string
    {
        try {
            $files = $this->entrypointsLookups
                ->getEntrypointsLookup()
                ->getCSSFiles('front_' . $template->value . '_content');
        } catch (EntrypointNotFoundException) {
            return null;
        }
        return $files[0] ?? null;
    }

    /**
     * Thèmes du back-office proposés, avec leur nom
     * @return array<int, array{id: string, label: string}>
     */
    private function getThemes(): array
    {
        return array_map(
            fn(AdminTemplate $theme) => ['id' => $theme->value, 'label' => $theme->getLabel()],
            AdminTemplate::cases(),
        );
    }

    /**
     * Utilisateur d'origine pendant une usurpation
     * @return User|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getImpersonator(): ?User
    {
        $token = $this->getSecurity()->getToken();
        $original = $token instanceof SwitchUserToken ? $token->getOriginalToken()->getUser() : null;
        return $original instanceof User ? $original : null;
    }

    /**
     * Prénom et nom, l'identifiant à défaut
     * @param User $user
     * @return string
     */
    private function getDisplayName(User $user): string
    {
        $name = trim(($user->getFirstname() ?? '') . ' ' . ($user->getLastname() ?? ''));
        return $name !== '' ? $name : (string) $user->getLogin();
    }

    /**
     * Initiales du prénom et du nom, première lettre de l'identifiant à défaut
     * @param User $user
     * @return string
     */
    private function getInitials(User $user): string
    {
        $initials = mb_substr($user->getFirstname() ?? '', 0, 1) . mb_substr($user->getLastname() ?? '', 0, 1);
        return mb_strtoupper($initials !== '' ? $initials : mb_substr((string) $user->getLogin(), 0, 1));
    }

    /**
     * Messages bruts (ICU non formaté) des domaines envoyés avec la page, en objet JSON même vides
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

    /**
     * Informations de la barre de debug, en environnement dev seulement
     * @return array<string, mixed>|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getDebug(): ?array
    {
        if ($this->getParameterBag()->get('kernel.environment') !== 'dev') {
            return null;
        }
        $users = array_map(
            fn(array $user): array => [...$user, 'role' => $this->getRoleLabel([$user['role']])],
            $this->devInfoService->getLoginUsers(),
        );
        return [...$this->devInfoService->getInfo(), 'users' => $users];
    }

    /**
     * Nom traduit du rôle du back-office le plus élevé, le premier rôle brut à défaut
     * @param string[] $roles
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getRoleLabel(array $roles): string
    {
        $translator = $this->getTranslator();
        return match (Role::highest($roles)) {
            Role::SUPER_ADMIN => $translator->trans('admin_app.role.super_admin', domain: 'admin_app'),
            Role::ADMIN => $translator->trans('admin_app.role.admin', domain: 'admin_app'),
            Role::CONTRIBUTOR => $translator->trans('admin_app.role.contributor', domain: 'admin_app'),
            Role::USER => $translator->trans('admin_app.role.user', domain: 'admin_app'),
            null => $roles[0] ?? '',
        };
    }
}
