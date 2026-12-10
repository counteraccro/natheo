<?php

declare(strict_types=1);

/**
 * @author Gourdon Aymeric
 * @version 1.3
 * Service lier à l'objet user
 */

namespace App\Service\Admin\System\User;

use App\Entity\Admin\Content\Page\PageRevision;
use App\Entity\Admin\System\User;
use App\Repository\Admin\Content\Page\PageRevisionRepository;
use App\Service\Admin\AppAdminHandlerService;
use App\Service\Admin\AppAdminService;
use App\Service\Admin\System\OptionUserService;
use App\Service\Admin\System\User\Anonymous;
use App\Enum\Admin\System\User\Role;
use Exception;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\String\ByteString;

class UserService extends AppAdminService
{
    /**
     * Politique de mot de passe : une expression par règle, toutes obligatoires
     */
    public const array PASSWORD_RULES = [
        'length' => '/^.{8,}$/su',
        'uppercase' => '/[A-Z]/',
        'lowercase' => '/[a-z]/',
        'digit' => '/[0-9]/',
        'special' => '/[#?!@$%^&*-]/',
    ];

    /**
     * @param ContainerInterface $handlers
     * @param OptionUserService $optionUserService
     */
    public function __construct(
        #[AutowireLocator(AppAdminHandlerService::HANDLERS)] ContainerInterface $handlers,
        private readonly OptionUserService $optionUserService,
    ) {
        parent::__construct($handlers);
    }

    /**
     * Détermine si l'utilisateur courant peut gérer (modifier, désactiver, supprimer, incarner) le user.
     * Le fondateur et un compte anonymisé ne sont gérables par personne, un super admin uniquement par le fondateur,
     * et l'utilisateur courant ne peut pas se gérer lui-même
     * @param User $user
     * @param User|null $currentUser utilisateur qui agit, l'utilisateur connecté par défaut
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function canManage(User $user, ?User $currentUser = null): bool
    {
        $currentUser ??= $this->getSecurity()->getUser();
        if (!($currentUser instanceof User)) {
            return false;
        }
        return $this->canManageAccount(
            $currentUser,
            (int) $user->getId(),
            (bool) $user->isFounder(),
            (bool) $user->isAnonymous(),
            Role::SUPER_ADMIN->isGrantedTo($user),
        );
    }

    /**
     * Règle de canManage() sur les champs d'un compte, pour une liste lue sans charger les entités
     * @param User $currentUser utilisateur qui agit
     * @param int $id
     * @param bool $founder
     * @param bool $anonymous
     * @param bool $superAdmin
     * @return bool
     */
    public function canManageAccount(User $currentUser, int $id, bool $founder, bool $anonymous, bool $superAdmin): bool
    {
        if ($founder || $anonymous || $currentUser->getId() === $id) {
            return false;
        }
        return !$superAdmin || $currentUser->isFounder();
    }

    /**
     * Détermine si l'utilisateur courant peut donner le rôle : seul le fondateur donne le rôle super admin
     * @param Role $role
     * @param User|null $currentUser utilisateur qui agit, l'utilisateur connecté par défaut
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function canGiveRole(Role $role, ?User $currentUser = null): bool
    {
        $currentUser ??= $this->getSecurity()->getUser();
        if (!($currentUser instanceof User)) {
            return false;
        }
        return $role !== Role::SUPER_ADMIN || $currentUser->isFounder();
    }

    /**
     * Vérifie que le mot de passe respecte la politique de sécurité
     * (8 caractères minimum, une majuscule, une minuscule, un chiffre et un caractère spécial)
     * @param string $password
     * @return bool
     */
    public function isValidPassword(string $password): bool
    {
        return $this->getMissingPasswordRules($password) === [];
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
        return $this->getUserPasswordHasher()->isPasswordValid($user, $password);
    }

    /**
     * Règles de PASSWORD_RULES que le mot de passe ne respecte pas
     * @param string $password
     * @return string[] clés de PASSWORD_RULES
     */
    public function getMissingPasswordRules(string $password): array
    {
        return array_keys(
            array_filter(self::PASSWORD_RULES, fn(string $pattern) => preg_match($pattern, $password) !== 1),
        );
    }

    /**
     * Met à jour le mot de passe de l'utilisateur passé en paramètre (ses sessions API sont révoquées par
     * UserSessionRevocationListener)
     * @param User $user
     * @param $password
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function updatePassword(User $user, string $password): void
    {
        $passwordHasher = $this->getUserPasswordHasher();

        $user->setPassword($passwordHasher->hashPassword($user, $password));
        $this->save($user);
    }

    /**
     * Anonymise un user ; le fichier de son avatar n'est supprimé qu'après l'écriture réussie
     * @param User $user
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws Exception
     */
    public function anonymizer(User $user): void
    {
        $avatar = $user->getAvatar();
        $anonymous = new Anonymous($user);
        $user = $anonymous->anonymizer();
        $this->save($user);
        if ($this->getResponseAjax()['success']) {
            $this->removeAvatarFile($avatar);
        }
    }

    /**
     * Supprime un utilisateur : ses contenus restent, sans auteur, les révisions de sa page pas encore créée
     * sont supprimées et le fichier de son avatar après l'écriture réussie
     * @param User $user
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws \Doctrine\DBAL\Exception
     */
    public function removeUser(User $user): void
    {
        /** @var PageRevisionRepository $revisionRepository */
        $revisionRepository = $this->getRepository(PageRevision::class);
        $connection = $this->getEntityManager()->getConnection();
        $connection->beginTransaction();
        $avatar = $user->getAvatar();
        $revisionRepository->removeNewPageRevisions($user);
        $this->remove($user);
        // remove() journalise l'échec sans le relancer : les révisions ne partent qu'avec l'utilisateur
        if ($this->getResponseAjax()['success']) {
            $connection->commit();
            $this->removeAvatarFile($avatar);
            return;
        }
        $connection->rollBack();
    }

    /**
     * Supprime le fichier d'un avatar du dossier des avatars
     * @param string|null $avatar nom du fichier
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function removeAvatarFile(?string $avatar): void
    {
        if ($avatar === null || $avatar === '') {
            return;
        }
        $directory = (string) $this->getParameterBag()->get('app.folder.upload.avatar');
        (new Filesystem())->remove($directory . DIRECTORY_SEPARATOR . basename($avatar));
    }

    /**
     * Retourne une liste de mail sous la forme d'un tableau d'une liste de user
     * @param array $liste
     * @return array
     */
    public function getTabMailByListeUser(array $liste): array
    {
        $return = [];
        /** @var User $user */
        foreach ($liste as $user) {
            $return[] = $user->getEmail();
        }
        return $return;
    }

    /**
     * Crée un nouvel user avec un mot de passe aléatoire et ses options par défaut, en une seule écriture
     * Si le champ login est vide, la valeur avant le @ de l'email sera prise.
     * @param User $user
     * @return User
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function addUser(User $user): User
    {
        $password = ByteString::fromRandom(20)->toString();
        if ($user->getLogin() === null || $user->getLogin() === '') {
            $user->setLogin(explode('@', $user->getEmail())[0]);
        }
        $user->setPassword($this->getUserPasswordHasher()->hashPassword($user, $password));
        $this->optionUserService->createOptionsUser($user);
        $this->save($user);
        return $user;
    }

    /**
     * Retourne un user en fonction de son login et mot de passe
     * @param string $email
     * @param string $password
     * @return User|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getUserByEmailAndPassword(string $email, string $password): ?User
    {
        $repo = $this->getRepository(User::class);
        /** @var User $user */

        $passwordHasher = $this->getUserPasswordHasher();

        $user = $repo->loadUserByIdentifier($email);
        if ($user === null) {
            // Hash factice pour ne pas révéler l'existence du compte via le temps de réponse
            $passwordHasher->hashPassword(new User(), $password);
            return null;
        }

        if ($passwordHasher->isPasswordValid($user, $password)) {
            return $user;
        }
        return null;
    }
}
