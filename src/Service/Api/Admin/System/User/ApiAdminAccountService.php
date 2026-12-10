<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Compte de l'utilisateur de la session par l'API d'administration : profil, avatar, mot de passe, fermeture
 */

namespace App\Service\Api\Admin\System\User;

use App\Api\V2\Exception\ConflictException;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Global\Notification\Notification;
use App\Enum\Admin\System\User\Role;
use App\Repository\Admin\System\UserRepository;
use App\Service\Admin\NotificationService;
use App\Service\Admin\System\User\UserMailService;
use App\Service\Api\AppApiService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\ByteString;
use Symfony\Contracts\Service\Attribute\Required;

class ApiAdminAccountService extends AppApiService
{
    /**
     * Types MIME acceptés pour un avatar, avec leur extension
     * @var array<string, string>
     */
    public const array AVATAR_TYPES = ['image/gif' => 'gif', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

    /**
     * Poids maximal d'un avatar, en octets
     * @var int
     */
    public const int AVATAR_MAX_SIZE = 1024 * 1024;

    private ApiAdminUserService $adminUserService;

    private UserMailService $userMailService;

    private NotificationService $notificationService;

    /**
     * @param ApiAdminUserService $adminUserService
     * @param UserMailService $userMailService
     * @param NotificationService $notificationService
     * @return void
     */
    #[Required]
    public function setAccountServices(
        ApiAdminUserService $adminUserService,
        UserMailService $userMailService,
        NotificationService $notificationService,
    ): void {
        $this->adminUserService = $adminUserService;
        $this->userMailService = $userMailService;
        $this->notificationService = $notificationService;
    }

    /**
     * Un super administrateur ne désactive ni ne supprime son propre compte
     * @param User $user
     * @return bool
     */
    public function canClose(User $user): bool
    {
        return !Role::SUPER_ADMIN->isGrantedTo($user);
    }

    /**
     * Modifie le profil, une valeur null restant inchangée
     * @param User $user
     * @param string|null $login vide, il reprend le début de l'adresse email
     * @param string|null $firstname
     * @param string|null $lastname
     * @param string|null $description
     * @return User
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function update(
        User $user,
        ?string $login = null,
        ?string $firstname = null,
        ?string $lastname = null,
        ?string $description = null,
    ): User {
        if ($description !== null) {
            $description = trim($description);
            $user->setDescription($description === '' ? null : $description);
        }
        return $this->adminUserService->update($user, login: $login, firstname: $firstname, lastname: $lastname);
    }

    /**
     * Désactive le compte de l'utilisateur, ce qui ferme ses sessions, et prévient les super administrateurs
     * @param User $user
     * @return void
     * @throws ConflictException pour un super administrateur
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function disable(User $user): void
    {
        if (!$this->canClose($user)) {
            throw new ConflictException($this->getTranslator()->trans('user.error.close_super_admin', domain: 'user'));
        }
        $this->adminUserService->update($user, disabled: true);
        $this->userMailService->sendSelfDisabled($user);
        $this->notifySuperAdmins(Notification::SELF_DISABLED, (string) $user->getLogin());
    }

    /**
     * Anonymise ou supprime le compte de l'utilisateur selon les options du site et prévient les super administrateurs
     * @param User $user
     * @return string mode appliqué, ApiAdminUserService::DELETION_ANONYMIZE ou DELETION_DELETE
     * @throws ConflictException pour un super administrateur ou quand la suppression des données est fermée
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function remove(User $user): string
    {
        if (!$this->canClose($user)) {
            throw new ConflictException($this->getTranslator()->trans('user.error.close_super_admin', domain: 'user'));
        }
        $before = clone $user;
        $mode = $this->adminUserService->delete($user);
        $anonymized = $mode === ApiAdminUserService::DELETION_ANONYMIZE;
        $this->userMailService->sendSelfRemoved($before, $anonymized);
        $this->notifySuperAdmins(
            $anonymized ? Notification::SELF_ANONYMOUS : Notification::SELF_DELETE,
            (string) $before->getLogin(),
        );
        return $mode;
    }

    /**
     * Remplace l'avatar : le nouveau fichier est enregistré avant que la colonne change, l'ancien supprimé ensuite
     * @param User $user
     * @param UploadedFile $file fichier validé (type et poids)
     * @return User
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function replaceAvatar(User $user, UploadedFile $file): User
    {
        $extension = self::AVATAR_TYPES[(string) $file->getMimeType()] ?? 'png';
        $name = 'avatar-' . $user->getId() . '-' . ByteString::fromRandom(12)->toString() . '.' . $extension;
        $file->move($this->getAvatarDirectory(), $name);

        $previous = $user->getAvatar();
        $this->saveOrFail($user->setAvatar($name));
        $this->getUserService()->removeAvatarFile($previous);
        return $user;
    }

    /**
     * Retire l'avatar, le fichier étant supprimé après l'écriture
     * @param User $user
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function removeAvatar(User $user): void
    {
        $previous = $user->getAvatar();
        if ($previous === null) {
            return;
        }
        $this->saveOrFail($user->setAvatar(null));
        $this->getUserService()->removeAvatarFile($previous);
    }

    /**
     * Vrai si le mot de passe est celui du compte
     * @param User $user
     * @param string $password
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function isCurrentPassword(User $user, string $password): bool
    {
        return $this->getUserService()->isCurrentPassword($user, $password);
    }

    /**
     * Règles de la politique de mot de passe que le mot de passe ne respecte pas
     * @param string $password
     * @return string[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getMissingPasswordRules(string $password): array
    {
        return $this->getUserService()->getMissingPasswordRules($password);
    }

    /**
     * Change le mot de passe ; les autres sessions de l'utilisateur sont fermées (UserSessionRevocationListener)
     * @param User $user
     * @param string $password
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function changePassword(User $user, string $password): void
    {
        $this->getUserService()->updatePassword($user, $password);
    }

    /**
     * Notification aux super administrateurs actifs, si les notifications sont ouvertes
     * @param Notification $notification
     * @param string $login
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function notifySuperAdmins(Notification $notification, string $login): void
    {
        /** @var UserRepository $repository */
        $repository = $this->getRepository(User::class);
        foreach ($repository->findByRole(Role::SUPER_ADMIN->value) as $admin) {
            $this->notificationService->add($admin, $notification->value, ['login' => $login]);
        }
    }

    /**
     * Enregistre le compte ; une erreur remonte, pour ne pas supprimer l'ancien avatar d'un compte non modifié
     * @param User $user
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function saveOrFail(User $user): void
    {
        /** @var UserRepository $repository */
        $repository = $this->getRepository(User::class);
        $repository->save($user, true);
    }

    /**
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getAvatarDirectory(): string
    {
        return (string) $this->getParameterBag()->get('app.folder.upload.avatar');
    }
}
