<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Emails du module des utilisateurs : une erreur d'envoi est journalisée et ne fait pas échouer l'action
 */

namespace App\Service\Admin\System\User;

use App\Entity\Admin\System\User;
use App\Enum\Admin\System\Mail\MailKey;
use App\Enum\Admin\System\User\Role;
use App\Repository\Admin\System\UserRepository;
use App\Service\Admin\AppAdminHandlerService;
use App\Service\Admin\AppAdminService;
use App\Service\Admin\System\Mail\KeyWord;
use App\Service\Admin\System\MailService;
use League\CommonMark\Exception\CommonMarkException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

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
        $key = $this->getUserData()->generateResetPasswordKey($user);
        $mail = $this->mailService->getByKey(MailKey::CREATE_ACCOUNT_ADM->value);
        $tabKeyWord = (new KeyWord($mail->getKey()))->getTabMailCreateAccountAdm(
            $user,
            $creator,
            $this->getRouter()->generate('auth_change_new_password_user', ['key' => $key]),
            $this->getOptionSystemService(),
        );
        return $this->send($this->mailService->getDefaultParams($mail, $tabKeyWord), [$user->getEmail()]);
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
        $key = $this->getUserData()->generateResetPasswordKey($user);
        $mail = $this->mailService->getByKey(MailKey::RESET_PASSWORD->value);
        $tabKeyWord = (new KeyWord($mail->getKey()))->getTabMailResetPassword(
            $user,
            $sender,
            $this->getRouter()->generate('auth_change_password_user', ['key' => $key]),
            $this->getOptionSystemService(),
        );
        return $this->send($this->mailService->getDefaultParams($mail, $tabKeyWord), [$user->getEmail()]);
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
     * Envoie aux super admins actifs un email dont les mots-clés décrivent l'utilisateur
     * @param MailKey $mailKey
     * @param User $user
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function sendToSuperAdmins(MailKey $mailKey, User $user): bool
    {
        $optionSystemService = $this->getOptionSystemService();
        if (!$optionSystemService->canSendMailNotification()) {
            return true;
        }

        $mail = $this->mailService->getByKey($mailKey->value);
        $tabKeyWord = (new KeyWord($mail->getKey()))->getTabMailSelfDisabled($user, $optionSystemService);

        /** @var UserRepository $repository */
        $repository = $this->getRepository(User::class);
        $to = array_map(fn(User $admin) => $admin->getEmail(), $repository->findByRole(Role::SUPER_ADMIN->value));
        return $this->send($this->mailService->getDefaultParams($mail, $tabKeyWord), $to);
    }

    /**
     * Envoie un email à chaque destinataire ; la première erreur arrête l'envoi et est journalisée
     * @param array $params paramètres de MailService::getDefaultParams()
     * @param string[] $to
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function send(array $params, array $to): bool
    {
        try {
            foreach ($to as $email) {
                $params[MailService::TO] = $email;
                $this->mailService->sendMail($params);
            }
        } catch (CommonMarkException | TransportExceptionInterface $exception) {
            $this->getLogger()->error($exception->getMessage());
            return false;
        }
        return true;
    }
}
