<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.3
 * Class qui charge les class nécessaire en autowrite pour l'API front
 */
namespace App\Service\Api;

use App\Service\Admin\Content\Page\PageDraftService;
use App\Service\Admin\Content\Page\PageService;
use App\Service\Admin\MarkdownEditorService;
use App\Service\Admin\Module\AdminMenuBuilder;
use App\Service\Admin\Module\ModuleActivationService;
use App\Service\Admin\System\ApiTokenService;
use App\Service\Admin\System\OptionConfigService;
use App\Service\Admin\System\OptionSystemService;
use App\Service\Admin\Option\SystemOptions;
use App\Service\Admin\Option\UserOptions;
use App\Service\Admin\System\OptionUserService;
use App\Service\Admin\System\User\UserService;
use App\Service\Api\Admin\Content\Page\PageContentWriter;
use App\Service\Api\Content\ApiMenuService;
use App\Service\Api\Content\Page\ApiPageContentService;
use App\Service\Api\System\User\UserSessionService;
use App\Service\Global\Media\MediaStorage;
use App\Service\Global\Media\MediaUrlBuilder;
use App\Service\Global\MarkdownService;
use App\Service\Global\SupportedLocales;
use App\Translation\Admin\Global\GridTranslate;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBagInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Contracts\Service\Attribute\SubscribedService;
use Symfony\Contracts\Translation\TranslatorInterface;

class AppApiHandlerService
{
    public function __construct(
        #[
            AutowireLocator([
                'logger' => LoggerInterface::class,
                'entityManager' => EntityManagerInterface::class,
                'containerBag' => ContainerBagInterface::class,
                'translator' => TranslatorInterface::class,
                'router' => UrlGeneratorInterface::class,
                'security' => Security::class,
                'requestStack' => RequestStack::class,
                'parameterBag' => ParameterBagInterface::class,
                'optionSystemService' => OptionSystemService::class,
                'systemOptions' => SystemOptions::class,
                'userOptions' => UserOptions::class,
                'supportedLocales' => SupportedLocales::class,
                'optionConfigService' => OptionConfigService::class,
                'optionUserService' => OptionUserService::class,
                'pageService' => PageService::class,
                'pageDraftService' => PageDraftService::class,
                'pageContentWriter' => PageContentWriter::class,
                'apiMenuService' => ApiMenuService::class,
                'apiPageContentService' => ApiPageContentService::class,
                'kernel' => KernelInterface::class,
                'markdownEditorService' => MarkdownEditorService::class,
                'accessDecisionManager' => AccessDecisionManagerInterface::class,
                'userService' => UserService::class,
                'userSessionService' => UserSessionService::class,
                'apiTokenService' => ApiTokenService::class,
                'moduleActivationService' => ModuleActivationService::class,
                'adminMenuBuilder' => AdminMenuBuilder::class,
                'mediaStorage' => MediaStorage::class,
                'mediaUrlBuilder' => MediaUrlBuilder::class,
                'markdownService' => MarkdownService::class,
                'apiAuthUserLimiter' => new SubscribedService(
                    'apiAuthUserLimiter',
                    RateLimiterFactoryInterface::class,
                    attributes: new Autowire(service: 'limiter.api_auth_user'),
                ),
            ]),
        ]
        protected ContainerInterface $handlers,
    ) {}

    /**
     * Retourne l'interface LoggerInterface
     * @return LoggerInterface
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getLogger(): LoggerInterface
    {
        return $this->handlers->get('logger');
    }

    /**
     * Retourne l'interface EntityManagerInterface
     * @return EntityManagerInterface
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getEntityManager(): EntityManagerInterface
    {
        return $this->handlers->get('entityManager');
    }

    /**
     * Retourne la class GridTranslate
     * @return GridTranslate
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getGridTranslate(): GridTranslate
    {
        return $this->handlers->get('gridTranslate');
    }

    /**
     * Retourne l'interface KernelInterface
     * @return KernelInterface
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getKernel(): KernelInterface
    {
        return $this->handlers->get('kernel');
    }

    /**
     * Retourne l'interface ParameterBagInterface
     * @return ParameterBagInterface
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getParameterBag(): ParameterBagInterface
    {
        return $this->handlers->get('parameterBag');
    }

    /**
     * Retourne la class Security
     * @return Security
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getSecurity(): Security
    {
        return $this->handlers->get('security');
    }

    /** Retourne l'interface UrlGeneratorInterface
     * @return UrlGeneratorInterface
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getRouter(): UrlGeneratorInterface
    {
        return $this->handlers->get('router');
    }

    /**
     * Retourne la class OptionSystemService
     * @return OptionSystemService
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getOptionSystemService(): OptionSystemService
    {
        return $this->handlers->get('optionSystemService');
    }

    /**
     * Retourne les langues du site
     * @return string[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getSupportedLocales(): array
    {
        return $this->handlers->get('supportedLocales')->getAll();
    }

    /**
     * Retourne la class OptionConfigService
     * @return OptionConfigService
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getOptionConfigService(): OptionConfigService
    {
        return $this->handlers->get('optionConfigService');
    }

    /**
     * Retourne la class OptionUserService
     * @return OptionUserService
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getOptionUserService(): OptionUserService
    {
        return $this->handlers->get('optionUserService');
    }

    /**
     * Retourne la class UserService
     * @return UserService
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getUserService(): UserService
    {
        return $this->handlers->get('userService');
    }

    /**
     * Retourne la class UserSessionService
     * @return UserSessionService
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getUserSessionService(): UserSessionService
    {
        return $this->handlers->get('userSessionService');
    }

    /**
     * Retourne la class ApiTokenService
     * @return ApiTokenService
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getApiTokenService(): ApiTokenService
    {
        return $this->handlers->get('apiTokenService');
    }

    /**
     * Retourne le limiteur des tentatives d'authentification des utilisateurs
     * @return RateLimiterFactoryInterface
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getApiAuthUserLimiter(): RateLimiterFactoryInterface
    {
        return $this->handlers->get('apiAuthUserLimiter');
    }

    /**
     * Récupère la class RequestStack
     * @return RequestStack
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getRequestStack(): RequestStack
    {
        return $this->handlers->get('requestStack');
    }

    /**
     * Retourne l'interface ContainerBagInterface
     * @return ContainerBagInterface
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getContainerBag(): ContainerBagInterface
    {
        return $this->handlers->get('containerBag');
    }

    /**
     * Retourne l'interface Translator
     * @return TranslatorInterface
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getTranslator(): TranslatorInterface
    {
        return $this->handlers->get('translator');
    }

    /**
     * Retourne PageService
     * @return PageService
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getPageService(): PageService
    {
        return $this->handlers->get('pageService');
    }

    /**
     * Retourne PageDraftService
     * @return PageDraftService
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getPageDraftService(): PageDraftService
    {
        return $this->handlers->get('pageDraftService');
    }

    /**
     * Retourne PageContentWriter
     * @return PageContentWriter
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getPageContentWriter(): PageContentWriter
    {
        return $this->handlers->get('pageContentWriter');
    }

    /**
     * Retourne ApiMenuService
     * @return ApiMenuService
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getApiMenuService(): ApiMenuService
    {
        return $this->handlers->get('apiMenuService');
    }

    /**
     * Retourne ApiPageContentService
     * @return ApiPageContentService
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getApiPageContentService(): ApiPageContentService
    {
        return $this->handlers->get('apiPageContentService');
    }

    /**
     * Retourne un MarkdownEditorService
     * @return MarkdownEditorService
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getMarkdownEditorService(): MarkdownEditorService
    {
        return $this->handlers->get('markdownEditorService');
    }

    /**
     * Retourne un AccessDecisionManagerInterface
     * @return AccessDecisionManagerInterface
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getAccessDecisionManager(): AccessDecisionManagerInterface
    {
        return $this->handlers->get('accessDecisionManager');
    }

    /**
     * @return ModuleActivationService
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getModuleActivationService(): ModuleActivationService
    {
        return $this->handlers->get('moduleActivationService');
    }

    /**
     * @return AdminMenuBuilder
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getAdminMenuBuilder(): AdminMenuBuilder
    {
        return $this->handlers->get('adminMenuBuilder');
    }

    /**
     * @return MediaStorage
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getMediaStorage(): MediaStorage
    {
        return $this->handlers->get('mediaStorage');
    }

    /**
     * @return MediaUrlBuilder
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getMediaUrlBuilder(): MediaUrlBuilder
    {
        return $this->handlers->get('mediaUrlBuilder');
    }

    /**
     * @return MarkdownService
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getMarkdownService(): MarkdownService
    {
        return $this->handlers->get('markdownService');
    }

    /**
     * Options système
     * @return SystemOptions
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getSystemOptions(): SystemOptions
    {
        return $this->handlers->get('systemOptions');
    }

    /**
     * Options des utilisateurs
     * @return UserOptions
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getUserOptions(): UserOptions
    {
        return $this->handlers->get('userOptions');
    }
}
