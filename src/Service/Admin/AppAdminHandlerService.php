<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Class qui charge les class nécessaire en autowrite
 */

namespace App\Service\Admin;

use App\Service\Admin\Content\Page\PageService;
use App\Service\Admin\Content\Tag\TagRender;
use App\Service\Admin\System\OptionConfigService;
use App\Service\Admin\System\OptionSystemService;
use App\Service\Admin\Option\SystemOptions;
use App\Service\Admin\Option\UserOptions;
use App\Service\Admin\System\User\UserDataService;
use App\Service\Global\Database\DataBase;
use App\Service\Global\Database\RawQueryManager;
use App\Service\Global\Database\RawResultQueryManager;
use App\Service\Global\EnvFile;
use App\Service\Global\SupportedLocales;
use App\Translation\Admin\Global\GridTranslate;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBagInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class AppAdminHandlerService
{
    /**
     * Handler
     */
    public const array HANDLERS = [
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
        'optionConfigService' => OptionConfigService::class,
        'gridService' => GridService::class,
        'markdownEditorService' => MarkdownEditorService::class,
        'userPasswordHasher' => UserPasswordHasherInterface::class,
        'mailer' => MailerInterface::class,
        'kernel' => KernelInterface::class,
        'gridTranslate' => GridTranslate::class,
        'database' => Database::class,
        'envFile' => EnvFile::class,
        'userData' => UserDataService::class,
        'rawQueryManager' => RawQueryManager::class,
        'rawResultQueryManager' => RawResultQueryManager::class,
        'pageService' => PageService::class,
        'accessDecisionManager' => AccessDecisionManagerInterface::class,
        'csrfTokenManager' => CsrfTokenManagerInterface::class,
        'tagRender' => TagRender::class,
        'managerRegistry' => ManagerRegistry::class,
        'validator' => ValidatorInterface::class,
        'supportedLocales' => SupportedLocales::class,
    ];

    public function __construct(#[AutowireLocator(self::HANDLERS)] protected ContainerInterface $handlers) {}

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
     * Retourne l'interface MailerInterface
     * @return MailerInterface
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getMailer(): MailerInterface
    {
        return $this->handlers->get('mailer');
    }

    /**
     * Retourne l'interface UserPasswordHasherInterface
     * @return UserPasswordHasherInterface
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getUserPasswordHasher(): UserPasswordHasherInterface
    {
        return $this->handlers->get('userPasswordHasher');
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
     * Langues du site
     * @return string[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getSupportedLocales(): array
    {
        return $this->handlers->get('supportedLocales')->getAll();
    }

    /**
     * Retourne la class MarkdownEditorService
     * @return MarkdownEditorService
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getMarkdownEditorService(): MarkdownEditorService
    {
        return $this->handlers->get('markdownEditorService');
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
     * Retourne la class GridService
     * @return GridService
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getGridService(): GridService
    {
        return $this->handlers->get('gridService');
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
     * Retourne le EnvFile
     * @return EnvFile
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getEnvFile(): EnvFile
    {
        return $this->handlers->get('envFile');
    }

    /**
     * Retourne Database
     * @return DataBase
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getDatabase(): DataBase
    {
        return $this->handlers->get('database');
    }

    /**
     * Retourne un userDataService
     * @return UserDataService
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getUserData(): UserDataService
    {
        return $this->handlers->get('userData');
    }

    /**
     * Retourne un rawQueryManager
     * @return RawQueryManager
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getRawQueryManager(): RawQueryManager
    {
        return $this->handlers->get('rawQueryManager');
    }

    /**
     * Retourne un RawResultQueryManager
     * @return RawResultQueryManager
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getRawResultQueryManager(): RawResultQueryManager
    {
        return $this->handlers->get('rawResultQueryManager');
    }

    /**
     * Retourne un PageService
     * @return PageService
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getPageService(): PageService
    {
        return $this->handlers->get('pageService');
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
     * Retourne l'interface CsrfTokenManagerInterface
     * @return CsrfTokenManagerInterface
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getCsrfTokenManager(): CsrfTokenManagerInterface
    {
        return $this->handlers->get('csrfTokenManager');
    }

    /**
     * Retourne le service de rendu HTML des tags
     * @return TagRender
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getTagRender(): TagRender
    {
        return $this->handlers->get('tagRender');
    }

    /**
     * Retourne le ManagerRegistry de Doctrine
     * @return ManagerRegistry
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getManagerRegistry(): ManagerRegistry
    {
        return $this->handlers->get('managerRegistry');
    }

    /**
     * Retourne le validateur Symfony
     * @return ValidatorInterface
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function getValidator(): ValidatorInterface
    {
        return $this->handlers->get('validator');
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
