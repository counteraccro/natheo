<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Emails du module des utilisateurs : une erreur est journalisée et ne fait pas échouer l'action
 */

namespace App\Service\Admin\System\User;

use App\Enum\Admin\System\Option\SystemOption;
use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Mail\MailKey;
use App\Enum\Admin\System\User\Role;
use App\Repository\Admin\System\UserRepository;
use App\Service\Admin\AppAdminHandlerService;
use App\Service\Admin\AppAdminService;
use App\Service\Admin\System\Mail\KeyWord;
use App\Service\Admin\System\MailService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;

class UserMailService extends AppAdminService
{
    /**
     * @param ContainerInterface $handlers
     * @param MailService $mailService
     */
    public function __construct(
        #[AutowireLocator(AppAdminHandlerService::HANDLERS)] ContainerInterface $handlers,
        private readonly MailService $mailService,
    ) {
        parent::__construct($handlers);
    }

    /**
     * Envoie au nouvel utilisateur le lien pour choisir son mot de passe
     * @param User $user compte créé
     * @param User $creator super admin qui a créé le compte
     * @return bool true si l'email est parti
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function sendAccountCreated(User $user, User $creator): bool
    {
        return $this->send(
            function () use ($user, $creator): array {
                $key = $this->getUserData()->generateResetPasswordKey($user);
                $mail = $this->mailService->getByKey(MailKey::CREATE_ACCOUNT_ADM->value);
                $tabKeyWord = (new KeyWord($mail->getKey()))->getTabMailCreateAccountAdm(
                    $user,
                    $creator,
                    $this->getRouter()->generate('auth_change_new_password_user', ['key' => $key]),
                    $this->getSystemOptions(),
                );
                return $this->mailService->getDefaultParams($mail, $tabKeyWord);
            },
            [(string) $user->getEmail()],
        );
    }

    /**
     * Envoie le lien de choix du mot de passe demandé par l'utilisateur lui-même
     * @param User $user
     * @param string $locale langue de l'email et de la page du lien
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function sendChangePassword(User $user, string $locale): bool
    {
        return $this->send(
            function () use ($user, $locale): array {
                $key = $this->getUserData()->generateResetPasswordKey($user);
                $mail = $this->mailService->getByKey(MailKey::CHANGE_PASSWORD->value);
                $tabKeyWord = (new KeyWord($mail->getKey()))->getMailChangePassword(
                    $user,
                    $this->getRouter()->generate('auth_change_password_user', ['key' => $key, '_locale' => $locale]),
                    $this->getSystemOptions(),
                );
                return $this->mailService->getDefaultParams($mail, $tabKeyWord, $locale);
            },
            [(string) $user->getEmail()],
        );
    }

    /**
     * Envoie à l'utilisateur le lien pour choisir un nouveau mot de passe
     * @param User $user compte dont le mot de passe est réinitialisé
     * @param User $sender utilisateur qui demande la réinitialisation
     * @return bool true si l'email est parti
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function sendPasswordReset(User $user, User $sender): bool
    {
        return $this->send(
            function () use ($user, $sender): array {
                $key = $this->getUserData()->generateResetPasswordKey($user);
                $mail = $this->mailService->getByKey(MailKey::RESET_PASSWORD->value);
                $tabKeyWord = (new KeyWord($mail->getKey()))->getTabMailResetPassword(
                    $user,
                    $sender,
                    $this->getRouter()->generate('auth_change_password_user', ['key' => $key]),
                    $this->getSystemOptions(),
                );
                return $this->mailService->getDefaultParams($mail, $tabKeyWord);
            },
            [(string) $user->getEmail()],
        );
    }

    /**
     * Prévient l'utilisateur de la désactivation de son compte par un administrateur
     * @param User $user
     * @param User $admin
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function sendAccountDisabled(User $user, User $admin): bool
    {
        return $this->sendAccountStatus(MailKey::ACCOUNT_ADM_DISABLE, $user, $admin);
    }

    /**
     * Prévient l'utilisateur de la réactivation de son compte par un administrateur
     * @param User $user
     * @param User $admin
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function sendAccountEnabled(User $user, User $admin): bool
    {
        return $this->sendAccountStatus(MailKey::ACCOUNT_ADM_ENABLE, $user, $admin);
    }

    /**
     * Prévient les super admins qu'un utilisateur a désactivé son compte, si l'option des emails est active
     * @param User $user
     * @return bool true si les emails sont partis ou que l'option est fermée
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function sendSelfDisabled(User $user): bool
    {
        return $this->sendToSuperAdmins(MailKey::SELF_DISABLED_ACCOUNT, $user);
    }

    /**
     * Prévient les super admins qu'un utilisateur a anonymisé ou supprimé son compte, si l'option des emails est
     * active
     * @param User $user copie du compte prise avant l'anonymisation ou la suppression
     * @param bool $anonymized true pour une anonymisation, false pour une suppression
     * @return bool true si les emails sont partis ou que l'option est fermée
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function sendSelfRemoved(User $user, bool $anonymized): bool
    {
        return $this->sendToSuperAdmins(
            $anonymized ? MailKey::SELF_ANONYMOUS_ACCOUNT : MailKey::SELF_DELETE_ACCOUNT,
            $user,
        );
    }

    /**
     * Email de changement d'état d'un compte, envoyé à son utilisateur si les emails sont activés
     * @param MailKey $mailKey
     * @param User $user
     * @param User $admin
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function sendAccountStatus(MailKey $mailKey, User $user, User $admin): bool
    {
        $systemOptions = $this->getSystemOptions();
        if (!$systemOptions->bool(SystemOption::MAIL_ENABLED)) {
            return true;
        }
        return $this->send(
            function () use ($mailKey, $user, $admin, $systemOptions): array {
                $mail = $this->mailService->getByKey($mailKey->value);
                $keyWord = new KeyWord($mail->getKey());
                $tabKeyWord =
                    $mailKey === MailKey::ACCOUNT_ADM_ENABLE
                        ? $keyWord->getTabMailAccountAdmEnabled($user, $admin, $systemOptions)
                        : $keyWord->getTabMailAccountAdmDisabled($user, $admin, $systemOptions);
                return $this->mailService->getDefaultParams($mail, $tabKeyWord);
            },
            [(string) $user->getEmail()],
        );
    }

    /**
     * Envoie aux super admins actifs un email dont les mots-clés décrivent l'utilisateur
     * @param MailKey $mailKey
     * @param User $user
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function sendToSuperAdmins(MailKey $mailKey, User $user): bool
    {
        $systemOptions = $this->getSystemOptions();
        if (!$systemOptions->bool(SystemOption::MAIL_ENABLED)) {
            return true;
        }

        /** @var UserRepository $repository */
        $repository = $this->getRepository(User::class);
        $to = array_map(
            fn(User $admin) => (string) $admin->getEmail(),
            $repository->findByRole(Role::SUPER_ADMIN->value),
        );
        return $this->send(function () use ($mailKey, $user, $systemOptions): array {
            $mail = $this->mailService->getByKey($mailKey->value);
            $tabKeyWord = (new KeyWord($mail->getKey()))->getTabMailSelfDisabled($user, $systemOptions);
            return $this->mailService->getDefaultParams($mail, $tabKeyWord);
        }, $to);
    }

    /**
     * Construit l'email puis l'envoie à chaque destinataire ; une erreur (modèle absent, envoi) arrête l'envoi et est
     * journalisée
     * @param callable(): array $buildParams paramètres de MailService::getDefaultParams()
     * @param string[] $to
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function send(callable $buildParams, array $to): bool
    {
        try {
            $params = $buildParams();
            foreach ($to as $email) {
                $params[MailService::TO] = $email;
                $this->mailService->sendMail($params);
            }
        } catch (\Exception $exception) {
            $this->getLogger()->error($exception->getMessage());
            return false;
        }
        return true;
    }
}
