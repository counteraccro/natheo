<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture et écriture des utilisateurs par l'API d'administration
 */

namespace App\Service\Api\Admin\System\User;

use App\Enum\Admin\System\Option\SystemOption;
use App\Api\V2\Exception\ConflictException;
use App\Api\V2\Output\Admin\System\User\AdminUserPermissions;
use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Global\Notification\Notification;
use App\Enum\Admin\System\User\Role;
use App\Enum\Admin\System\User\UserDataKey;
use App\Repository\Admin\System\UserRepository;
use App\Service\Admin\NotificationService;
use App\Service\Admin\System\User\UserMailService;
use App\Service\Api\AppApiService;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Service\Attribute\Required;

class ApiAdminUserService extends AppApiService
{
    /**
     * Mode de suppression : anonymisation du compte
     * @var string
     */
    public const string DELETION_ANONYMIZE = 'anonymize';

    /**
     * Mode de suppression : suppression du compte
     * @var string
     */
    public const string DELETION_DELETE = 'delete';

    private UserMailService $userMailService;

    private NotificationService $notificationService;

    /**
     * @param UserMailService $userMailService
     * @param NotificationService $notificationService
     * @return void
     */
    #[Required]
    public function setUserServices(UserMailService $userMailService, NotificationService $notificationService): void
    {
        $this->userMailService = $userMailService;
        $this->notificationService = $notificationService;
    }

    /**
     * Page de la collection d'administration (voir UserRepository::getAdminCollection())
     * @param AdminCollectionQuery $query
     * @param Role|null $role
     * @return Paginator
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getCollection(AdminCollectionQuery $query, ?Role $role): Paginator
    {
        return $this->getUserRepository()->getAdminCollection($query, $role);
    }

    /**
     * @param int $id
     * @return User|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function find(int $id): ?User
    {
        return $this->getUserRepository()->find($id);
    }

    /**
     * Vrai si l'adresse est déjà celle d'un autre compte, sans tenir compte de la casse
     * @param string $email
     * @param int|null $excludedId compte modifié
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function isEmailUsed(string $email, ?int $excludedId = null): bool
    {
        return $this->getUserRepository()->isEmailUsed($email, $excludedId);
    }

    /**
     * Seul le fondateur donne le rôle super administrateur
     * @param Role $role
     * @param User|null $currentUser
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function canGiveRole(Role $role, ?User $currentUser): bool
    {
        return $currentUser !== null && $this->getUserService()->canGiveRole($role, $currentUser);
    }

    /**
     * Droits de l'utilisateur de la session sur un compte
     * @param User|null $currentUser
     * @param int $id
     * @param bool $founder
     * @param bool $anonymous
     * @param bool $disabled
     * @param Role|null $role
     * @return AdminUserPermissions
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getPermissions(
        ?User $currentUser,
        int $id,
        bool $founder,
        bool $anonymous,
        bool $disabled,
        ?Role $role,
    ): AdminUserPermissions {
        $manage =
            $currentUser !== null &&
            $this->getUserService()->canManageAccount(
                $currentUser,
                $id,
                $founder,
                $anonymous,
                $role === Role::SUPER_ADMIN,
            );
        return new AdminUserPermissions(
            $manage,
            $manage,
            $manage && $this->getDeletionMode() !== null,
            $manage && !$disabled,
            $manage && !$disabled,
        );
    }

    /**
     * Droits de l'utilisateur de la session sur un compte chargé
     * @param User|null $currentUser
     * @param User $user
     * @return AdminUserPermissions
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getUserPermissions(?User $currentUser, User $user): AdminUserPermissions
    {
        return $this->getPermissions(
            $currentUser,
            (int) $user->getId(),
            (bool) $user->isFounder(),
            (bool) $user->isAnonymous(),
            (bool) $user->isDisabled(),
            Role::highest($user->getRoles()),
        );
    }

    /**
     * Date de la dernière connexion, enregistrée en timestamp, null si le compte ne s'est jamais connecté
     * @param string|null $timestamp
     * @return \DateTimeImmutable|null
     */
    public function toLastLoginAt(?string $timestamp): ?\DateTimeImmutable
    {
        if ($timestamp === null || !ctype_digit($timestamp)) {
            return null;
        }
        return (new \DateTimeImmutable('@' . $timestamp))->setTimezone(new \DateTimeZone(date_default_timezone_get()));
    }

    /**
     * Dernière connexion d'un compte chargé
     * @param User $user
     * @return \DateTimeImmutable|null
     */
    public function getLastLoginAt(User $user): ?\DateTimeImmutable
    {
        return $this->toLastLoginAt($user->getUserDataValue(UserDataKey::LAST_CONNEXION->value));
    }

    /**
     * Mode de suppression d'un compte selon les options du site, null quand la suppression est fermée
     * @return string|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getDeletionMode(): ?string
    {
        $options = $this->getSystemOptions();
        if (!$options->bool(SystemOption::DATA_DELETION)) {
            return null;
        }
        return $options->bool(SystemOption::USER_DELETION_ANONYMIZE) ? self::DELETION_ANONYMIZE : self::DELETION_DELETE;
    }

    /**
     * Crée un compte, lui envoie le lien pour choisir son mot de passe et la notification
     * de bienvenue ; une erreur d'envoi de l'email est journalisée sans faire échouer la création
     * @param User $creator
     * @param string $email
     * @param string|null $login
     * @param string|null $firstname
     * @param string|null $lastname
     * @param Role $role
     * @return User
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function create(
        User $creator,
        string $email,
        ?string $login,
        ?string $firstname,
        ?string $lastname,
        Role $role,
    ): User {
        $user = (new User())
            ->setEmail(trim($email))
            ->setLogin($this->clean($login))
            ->setFirstname($this->clean($firstname))
            ->setLastname($this->clean($lastname))
            ->setRoles([$role->value])
            ->setDisabled(false)
            ->setAnonymous(false)
            ->setFounder(false);
        $userService = $this->getUserService();
        $userService->addUser($user);
        if (!$userService->getResponseAjax()['success']) {
            throw new \RuntimeException('Le compte n\'a pas pu être enregistré');
        }

        $this->userMailService->sendAccountCreated($user, $creator);
        $this->notificationService->add($user, Notification::WELCOME->value, [
            'login' => $user->getLogin(),
            'role' => $role->getSlug(),
        ]);
        return $user;
    }

    /**
     * Modifie un compte, une valeur null restant inchangée
     * @param User $user
     * @param string|null $email
     * @param string|null $login vide, il reprend le début de l'adresse email
     * @param string|null $firstname
     * @param string|null $lastname
     * @param Role|null $role
     * @param bool|null $disabled
     * @param User|null $admin administrateur à l'origine du changement, prévenu par email quand l'état change
     * @return User
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function update(
        User $user,
        ?string $email = null,
        ?string $login = null,
        ?string $firstname = null,
        ?string $lastname = null,
        ?Role $role = null,
        ?bool $disabled = null,
        ?User $admin = null,
    ): User {
        $statusChanged = $disabled !== null && $disabled !== $user->isDisabled();
        if ($email !== null) {
            $user->setEmail(trim($email));
        }
        if ($login !== null) {
            $user->setLogin($this->clean($login) ?? explode('@', (string) $user->getEmail())[0]);
        }
        if ($firstname !== null) {
            $user->setFirstname($this->clean($firstname));
        }
        if ($lastname !== null) {
            $user->setLastname($this->clean($lastname));
        }
        if ($role !== null) {
            $user->setRoles([$role->value]);
        }
        if ($disabled !== null) {
            $user->setDisabled($disabled);
        }
        $this->save($user);
        if ($statusChanged && $admin !== null) {
            $disabled
                ? $this->userMailService->sendAccountDisabled($user, $admin)
                : $this->userMailService->sendAccountEnabled($user, $admin);
        }
        return $user;
    }

    /**
     * Anonymise ou supprime un compte selon les options du site ; ses contenus restent en ligne
     * @param User $user
     * @return string mode appliqué, DELETION_ANONYMIZE ou DELETION_DELETE
     * @throws ConflictException quand la suppression des données est fermée
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function delete(User $user): string
    {
        $mode =
            $this->getDeletionMode() ??
            throw new ConflictException($this->getTranslator()->trans('user.error.delete_closed', domain: 'user'));

        $userService = $this->getUserService();
        if ($mode === self::DELETION_ANONYMIZE) {
            $userService->anonymizer($user);
        } else {
            $userService->removeUser($user);
        }
        if (!$userService->getResponseAjax()['success']) {
            throw new \RuntimeException('Le compte n\'a pas pu être supprimé');
        }
        return $mode;
    }

    /**
     * Envoie au compte le lien pour choisir un nouveau mot de passe
     * @param User $user
     * @param User $sender
     * @return bool true si l'email est parti
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function resetPassword(User $user, User $sender): bool
    {
        return $this->userMailService->sendPasswordReset($user, $sender);
    }

    /**
     * @return UserRepository
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getUserRepository(): UserRepository
    {
        /** @var UserRepository $repository */
        $repository = $this->getRepository(User::class);
        return $repository;
    }
}
