<?php

declare(strict_types=1);

/**
 * @author Gourdon Aymeric
 * @version 1.2
 * Service lier à l'objet user
 */

namespace App\Service\Admin\System\User;

use App\Entity\Admin\Content\Page\PageRevision;
use App\Entity\Admin\System\User;
use App\Repository\Admin\Content\Page\PageRevisionRepository;
use App\Service\Admin\AppAdminHandlerService;
use App\Service\Admin\AppAdminService;
use App\Service\Admin\GridService;
use App\Service\Admin\System\OptionUserService;
use App\Service\Admin\System\User\Anonymous;
use App\Service\Global\User\AvatarUrl;
use App\Enum\Admin\System\User\Role;
use Doctrine\ORM\Tools\Pagination\Paginator;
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
     * Retourne une liste de user paginé
     * @param int $page
     * @param int $limit
     * @param array $queryParams
     * @return Paginator
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getAllPaginate(int $page, int $limit, array $queryParams): Paginator
    {
        $repo = $this->getRepository(User::class);
        return $repo->getAllPaginate($page, $limit, $queryParams);
    }

    /**
     * Construit le tableau de donnée à envoyer au tableau GRID
     * @param int $page
     * @param int $limit
     * @param array $queryParams
     * @return array
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getAllFormatToGrid(int $page, int $limit, array $queryParams): array
    {
        $translator = $this->getTranslator();
        $gridService = $this->getGridService();

        $column = [
            $translator->trans('user.grid.id', domain: 'user'),
            $translator->trans('user.grid.login', domain: 'user'),
            $translator->trans('user.grid.email', domain: 'user'),
            $translator->trans('user.grid.name', domain: 'user'),
            $translator->trans('user.grid.role', domain: 'user'),
            $translator->trans('user.grid.created_at', domain: 'user'),
            $translator->trans('user.grid.update_at', domain: 'user'),
            GridService::KEY_ACTION,
        ];

        $dataPaginate = $this->getAllPaginate($page, $limit, $queryParams);

        $nb = $dataPaginate->count();
        $data = [];
        foreach ($dataPaginate as $user) {
            /* @var User $user */

            $email = htmlspecialchars($user->getEmail());
            if ($user->isAnonymous()) {
                $email = '--@anonyme.com';
            }

            if ($user->isFounder()) {
                $roles = $translator->trans('user.form_update.role.founder', domain: 'user');
            } else {
                $roles = '';
                foreach ($user->getRoles() as $role) {
                    $roles .= $gridService->renderRole($role) . ', ';
                }
                $roles = substr($roles, 0, -2);
            }

            $paramBag = $this->getParameterBag();

            $avatar = '';
            $avatarUrl = AvatarUrl::file($user->getAvatar(), $paramBag->get('app.path.avatar'));
            if ($avatarUrl !== null) {
                $avatar =
                    '<span class="flex flex-col items-center"><img src="' .
                    $avatarUrl .
                    '" style="width: 40px; height: 40px; border-radius: 50%;" class="me-2" />';
            }

            $actions = $this->generateTabAction($user);
            $data[] = [
                $translator->trans('user.grid.id', domain: 'user') => $user->getId(),
                $translator->trans('user.grid.login', domain: 'user') =>
                    $avatar . htmlspecialchars((string) $user->getLogin()) . '</span>',
                $translator->trans('user.grid.email', domain: 'user') => $email,
                $translator->trans('user.grid.name', domain: 'user') => htmlspecialchars(
                    $user->getFirstname() . ' ' . $user->getLastname(),
                ),
                $translator->trans('user.grid.role', domain: 'user') => $roles,
                $translator->trans('user.grid.created_at', domain: 'user') => $user
                    ->getCreatedAt()
                    ->format('d/m/y H:i'),
                $translator->trans('user.grid.update_at', domain: 'user') => $user->getUpdateAt()->format('d/m/y H:i'),
                GridService::KEY_ACTION => $actions,
                'isDisabled' => $user->isDisabled(),
            ];
        }

        $tabReturn = [
            GridService::KEY_NB => $nb,
            GridService::KEY_DATA => $data,
            GridService::KEY_COLUMN => $column,
            GridService::KEY_RAW_SQL => $gridService->getFormatedSQLQuery($dataPaginate),
            GridService::KEY_LIST_ORDER_FIELD => [
                'id' => $translator->trans('user.grid.id', domain: 'user'),
                'login' => $translator->trans('user.grid.login', domain: 'user'),
                'email' => $translator->trans('user.grid.email', domain: 'user'),
                'firstname' => $translator->trans('user.grid.name', domain: 'user'),
                'createdAt' => $translator->trans('user.grid.created_at', domain: 'user'),
                'updateAt' => $translator->trans('user.grid.update_at', domain: 'user'),
            ],
        ];
        return $gridService->addAllDataRequiredGrid($tabReturn);
    }

    /**
     * Génère le tableau d'action pour le Grid des users
     * @param User $user
     * @return array[]|string[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function generateTabAction(User $user): array
    {
        $translator = $this->getTranslator();
        $router = $this->getRouter();
        $optionSystemService = $this->getOptionSystemService();

        $actions = [];

        if ($user->isAnonymous()) {
            return $actions;
        }

        $canManage = $this->canManage($user);
        $login = htmlspecialchars((string) $user->getLogin());
        if ($canManage) {
            // Bouton disabled
            $actionDisabled = [
                'label' => [
                    'M3.933 13.909A4.357 4.357 0 0 1 3 12c0-1 4-6 9-6m7.6 3.8A5.068 5.068 0 0 1 21 12c0 1-3 6-9 6-.314 0-.62-.014-.918-.04M5 19 19 5m-4 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
                ],
                'type' => 'put',
                'color' => 'primary',
                'url' => $router->generate('admin_user_update_disabled', ['id' => $user->getId()]),
                'ajax' => true,
                'confirm' => true,
                'msgConfirm' => $translator->trans('user.confirm.disabled.message', ['{login}' => $login], 'user'),
            ];
            if ($user->isDisabled()) {
                $actionDisabled = [
                    'label' => [
                        'M21 12c0 1.2-4.03 6-9 6s-9-4.8-9-6c0-1.2 4.03-6 9-6s9 4.8 9 6Z',
                        'M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
                    ],
                    'color' => 'primary',
                    'type' => 'put',
                    'url' => $router->generate('admin_user_update_disabled', ['id' => $user->getId()]),
                    'ajax' => true,
                ];
            }

            $actions[] = $actionDisabled;

            // Bouton Delete
            $actionDelete = '';
            if ($optionSystemService->canDelete()) {
                $msgConfirm = $translator->trans('user.confirm.delete.message', ['{login}' => $login], 'user');
                $label = [
                    'M5 7h14m-9 3v8m4-8v8M10 3h4a1 1 0 0 1 1 1v3H9V4a1 1 0 0 1 1-1ZM6 7h12v13a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V7Z',
                ];
                $type = 'delete';
                if ($optionSystemService->canReplace()) {
                    $msgConfirm = $translator->trans('user.confirm.replace.message', ['{login}' => $login], 'user');
                    $label = [
                        'M16 12h4M4 18v-1a3 3 0 0 1 3-3h4a3 3 0 0 1 3 3v1a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1Zm8-10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
                    ];
                    $type = 'put';
                }

                $actionDelete = [
                    'label' => $label,
                    'type' => $type,
                    'color' => 'danger',
                    'url' => $router->generate('admin_user_ajax_delete', ['id' => $user->getId()]),
                    'ajax' => true,
                    'confirm' => true,
                    'msgConfirm' => $msgConfirm,
                ];
            }

            if ($actionDelete != '') {
                $actions[] = $actionDelete;
            }

            if (!$user->isDisabled()) {
                $actions[] = [
                    'label' => [
                        'M16 19h4a1 1 0 0 0 1-1v-1a3 3 0 0 0-3-3h-2m-2.236-4a3 3 0 1 0 0-4M3 18v-1a3 3 0 0 1 3-3h4a3 3 0 0 1 3 3v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1Zm8-10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
                    ],
                    'color' => 'success',
                    'id' => $user->getId(),
                    'url' => $router->generate('admin_user_switch', ['user' => $user->getEmail()]),
                    'ajax' => false,
                ];
            }
        }

        if ($canManage || $this->isCurrentUser($user)) {
            // Bouton edit
            $actions[] = [
                'label' => [
                    'M10.779 17.779 4.36 19.918 6.5 13.5m4.279 4.279 8.364-8.643a3.027 3.027 0 0 0-2.14-5.165 3.03 3.03 0 0 0-2.14.886L6.5 13.5m4.279 4.279L6.499 13.5m2.14 2.14 6.213-6.504M12.75 7.04 17 11.28',
                ],
                'color' => 'primary',
                'id' => $user->getId(),
                'url' => $router->generate('admin_user_update', ['id' => $user->getId()]),
                'ajax' => false,
            ];
        }

        return $actions;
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
     * Détermine si le user est l'utilisateur courant
     * @param User $user
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function isCurrentUser(User $user): bool
    {
        /** @var User|null $currentUser */
        $currentUser = $this->getSecurity()->getUser();
        return $currentUser !== null && $currentUser->getId() === $user->getId();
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
     * Retourne la liste des utilisateurs actifs ayant le rôle
     * @param string $role
     * @return User[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getByRole(string $role): array
    {
        $repo = $this->getRepository(User::class);
        return $repo->findByRole($role);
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
