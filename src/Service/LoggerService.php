<?php

declare(strict_types=1);

/**
 * @author Gourdon Aymeric
 * @version 3.0
 * Écriture des logs de connexion et de modification des données, dans la langue par défaut du site
 */

namespace App\Service;

use App\Service\Admin\Option\SystemOptions;
use App\Security\ApiUser;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBagInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\Translation\t;

class LoggerService extends AppService
{
    /**
     * Action doctrine persistance
     * @var string
     */
    const ACTION_DOCTRINE_PERSIST = 'persist';

    /**
     * Action doctrine suppression
     * @var string
     */
    const ACTION_DOCTRINE_REMOVE = 'remove';

    /**
     * Action doctrine modification
     * @var string
     */
    const ACTION_DOCTRINE_UPDATE = 'update';

    public function __construct(
        #[
            AutowireLocator([
                'entityManager' => EntityManagerInterface::class,
                'containerBag' => ContainerBagInterface::class,
                'translator' => TranslatorInterface::class,
                'security' => Security::class,
                'requestStack' => RequestStack::class,
                'authLogger' => LoggerInterface::class,
                'doctrineLogLogger' => LoggerInterface::class,
                'maintenanceLogger' => LoggerInterface::class,
                'systemOptions' => SystemOptions::class,
                'localeAware' => LocaleAwareInterface::class,
            ]),
        ]
        private readonly ContainerInterface $handlers,
    ) {
        parent::__construct($handlers);
    }

    /**
     * Permet de logger l'authentification de l'admin en fonction de $success
     * @param string $user
     * @param string $ip
     * @param bool $success true log info, false log warning
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function logAuthAdmin(string $user, string $ip, bool $success = true): void
    {
        $this->runInSystemLocale(function () use ($user, $ip, $success): void {
            if ($success) {
                $msg = $this->translator->trans('log.message.login_success', ['user' => $user, 'ip' => $ip], 'log');
                $level = LogLevel::INFO;
            } else {
                $msg = $this->translator->trans('log.message.login_failure', ['user' => $user, 'ip' => $ip], 'log');
                $level = LogLevel::WARNING;
            }
            $this->getAuthLogger()->log($level, $msg);
        });
    }

    /**
     * Permet de loger le switch d'utilisateur
     * @param string $user
     * @param string $userToSwitch
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function logSwitchUser(string $user, string $userToSwitch): void
    {
        $this->runInSystemLocale(function () use ($user, $userToSwitch): void {
            $msg = $this->translator->trans(
                'log.message.switch_user',
                ['user' => $user, 'userToSwitch' => $userToSwitch],
                'log',
            );
            $this->getAuthLogger()->warning($msg);
        });
    }

    /**
     * Permet d'enregistrer les logs venant du listener de doctrine
     * @param string $action
     * @param string $entity
     * @param mixed $id
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function logDoctrine(string $action, string $entity, mixed $id = -1): void
    {
        $currentUser = ApiUser::realUser($this->security->getUser());
        $parameters = [
            'entity' => $entity,
            'id' => $id,
            'user' => $currentUser?->getEmail() ?? 'John doe',
            'id_user' => $currentUser?->getId() ?? '-',
        ];
        [$message, $level] = match ($action) {
            self::ACTION_DOCTRINE_PERSIST => [t('log.message.entity_created', $parameters, 'log'), LogLevel::NOTICE],
            self::ACTION_DOCTRINE_REMOVE => [t('log.message.entity_removed', $parameters, 'log'), LogLevel::WARNING],
            self::ACTION_DOCTRINE_UPDATE => [t('log.message.entity_updated', $parameters, 'log'), LogLevel::INFO],
            default => [null, null],
        };
        if ($message === null) {
            return;
        }

        $this->runInSystemLocale(function () use ($message, $level): void {
            $this->getDoctrineLogLogger()->log($level, $message->trans($this->translator));
        });
    }

    /**
     * Trace la purge du journal des actions
     * @param int $count nombre d'actions supprimées
     * @param int $days durée de conservation en jours
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function logActionLogPurge(int $count, int $days): void
    {
        $this->logMaintenance(t('log.message.purge_action_log', ['count' => $count, 'days' => $days], 'log'));
    }

    /**
     * Trace la purge de l'historique des tâches en arrière-plan
     * @param int $count nombre de tâches supprimées
     * @param int $days durée de conservation
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function logBackgroundTaskPurge(int $count, int $days): void
    {
        $this->logMaintenance(t('log.message.purge_background_task', ['count' => $count, 'days' => $days], 'log'));
    }

    /**
     * Trace la purge des notifications lues
     * @param int $count nombre de notifications supprimées
     * @param int $days durée de conservation en jours
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function logNotificationPurge(int $count, int $days): void
    {
        $this->logMaintenance(t('log.message.purge_notification', ['count' => $count, 'days' => $days], 'log'));
    }

    /**
     * Écrit un message en info dans le canal maintenance
     * @param TranslatableMessage $message
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function logMaintenance(TranslatableMessage $message): void
    {
        $this->runInSystemLocale(function () use ($message): void {
            $this->handlers->get('maintenanceLogger')->info($message->trans($this->translator));
        });
    }

    /**
     * Exécute $callback avec la langue par défaut du site pour que les logs ne dépendent pas de la langue du
     * user courant, puis restaure la locale d'origine
     * @param callable $callback
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function runInSystemLocale(callable $callback): void
    {
        /** @var LocaleAwareInterface $localeAware */
        $localeAware = $this->handlers->get('localeAware');
        /** @var SystemOptions $systemOptions */
        $systemOptions = $this->handlers->get('systemOptions');

        $currentLocale = $localeAware->getLocale();
        $localeAware->setLocale($systemOptions->defaultLanguage());
        try {
            $callback();
        } finally {
            $localeAware->setLocale($currentLocale);
        }
    }

    /**
     * @return LoggerInterface
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getAuthLogger(): LoggerInterface
    {
        return $this->handlers->get('authLogger');
    }

    /**
     * @return LoggerInterface
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getDoctrineLogLogger(): LoggerInterface
    {
        return $this->handlers->get('doctrineLogLogger');
    }
}
