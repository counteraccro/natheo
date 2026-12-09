<?php

declare(strict_types=1);

namespace App\Repository\Admin\System;

use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\System\User;
use App\Entity\Admin\System\UserData;
use App\Enum\Admin\System\User\Role;
use App\Enum\Admin\System\User\UserDataKey;
use App\Repository\Trait\AdminCollectionQueryTrait;
use App\Repository\Trait\OrderedQueryTrait;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Security\User\UserLoaderInterface;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use App\Repository\Trait\AdminSearchQueryTrait;

/**
 * @extends ServiceEntityRepository<User>
 *
 * @method User|null find($id, $lockMode = null, $lockVersion = null)
 * @method User|null findOneBy(array $criteria, array $orderBy = null)
 * @method User[]    findAll()
 * @method User[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class UserRepository extends ServiceEntityRepository implements UserLoaderInterface, PasswordUpgraderInterface
{
    use OrderedQueryTrait;
    use AdminCollectionQueryTrait;
    use AdminSearchQueryTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function save(User $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(User $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Requête SQL pour authentification
     * @param string $identifier
     * @return User|null
     * @throws NonUniqueResultException
     */
    public function loadUserByIdentifier(string $identifier): ?User
    {
        $query = $this->createQueryBuilder('u')
            ->where('u.email = :email')
            ->setParameter('email', $identifier)
            ->andWhere('u.disabled = false')
            ->andWhere('u.anonymous = false');

        return $query->getQuery()->getOneOrNullResult();
    }

    /**
     * Retourne une liste de user Paginé
     * @param int $page
     * @param int $limit
     * @param string|null $search
     * @return Paginator
     */
    public function getAllPaginate(int $page, int $limit, array $queryParams): Paginator
    {
        $query = $this->createQueryBuilder(User::DEFAULT_ALIAS);
        $this->applyOrdering($query, User::class, $queryParams);

        if (isset($queryParams['search']) && $queryParams['search'] !== '') {
            $query->where(User::DEFAULT_ALIAS . '.email like :search');
            $query->orWhere(User::DEFAULT_ALIAS . '.login like :search');
            $query->orWhere(User::DEFAULT_ALIAS . '.firstname like :search');
            $query->orWhere(User::DEFAULT_ALIAS . '.lastname like :search');
            $query->setParameter('search', '%' . $queryParams['search'] . '%');
        }

        $paginator = new Paginator($query->getQuery(), true);
        $paginator
            ->getQuery()
            ->setFirstResult($limit * ($page - 1))
            ->setMaxResults($limit);
        return $paginator;
    }

    /**
     * Retourne la liste des utilisateurs actifs (non désactivés, non anonymisés) ayant le rôle
     * Le filtre sur le rôle est fait en PHP car le champ JSON roles ne se requête pas de la même façon
     * sous MySQL et PostgreSQL
     * @param string $role
     * @return User[]
     */
    public function findByRole(string $role): array
    {
        $users = $this->createQueryBuilder('u')
            ->where('u.disabled = false')
            ->andWhere('u.anonymous = false')
            ->orderBy('u.id', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();

        return array_values(array_filter($users, fn(User $user) => in_array($role, $user->getRoles(), true)));
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!($user instanceof User)) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', \get_class($user)));
        }

        $user->setPassword($newHashedPassword);
        $this->save($user, true);
    }

    /**
     * Page de la recherche globale : utilisateurs dont le login, le prénom, le nom ou l'email contient $term.
     * Chaque ligne vaut ['id', 'title' (login), 'firstname', 'lastname', 'email', 'avatar', 'createdAt', 'updatedAt']
     * @param string $term
     * @param int $page
     * @param int $limit
     * @return Paginator
     */
    public function getAdminSearchResults(string $term, int $page, int $limit): Paginator
    {
        $qb = $this->createQueryBuilder('user')->select(
            'user.id AS id',
            'user.login AS title',
            'user.firstname AS firstname',
            'user.lastname AS lastname',
            'user.email AS email',
            'user.avatar AS avatar',
            'user.createdAt AS createdAt',
            'user.updateAt AS updatedAt',
        );
        $qb->andWhere(
            $qb
                ->expr()
                ->orX(
                    $this->searchCondition('user.login'),
                    $this->searchCondition('user.firstname'),
                    $this->searchCondition('user.lastname'),
                    $this->searchCondition('user.email'),
                ),
        );
        return $this->paginateSearch($qb, $term, 'user.updateAt', 'user.id', $page, $limit);
    }

    /**
     * Page de la collection d'administration : champs du résumé en scalaires (ni mot de passe ni données liées),
     * dernière connexion en sous-requête
     * @param AdminCollectionQuery $query
     * @param Role|null $role
     * @return Paginator
     */
    public function getAdminCollection(AdminCollectionQuery $query, ?Role $role): Paginator
    {
        $qb = $this->createQueryBuilder('u')
            ->select(
                'u.id',
                'u.email',
                'u.login',
                'u.firstname',
                'u.lastname',
                'u.roles',
                'u.disabled',
                'u.founder',
                'u.anonymous',
                'u.avatar',
                'u.createdAt',
                'u.updateAt',
            )
            ->addSelect(
                '(SELECT lastLogin.value FROM ' .
                    UserData::class .
                    ' lastLogin WHERE lastLogin.user = u AND lastLogin.key = :last_login_key) AS lastLoginAt',
            )
            ->setParameter('last_login_key', UserDataKey::LAST_CONNEXION->value);

        if ($role !== null) {
            $qb->andWhere('JSON_TEXT(u.roles) LIKE :role')->setParameter('role', '%"' . $role->value . '"%');
        }

        return $this->paginateAdminCollection(
            $qb,
            $query,
            [
                'id' => 'u.id',
                'email' => 'u.email',
                'login' => 'u.login',
                'firstname' => 'u.firstname',
                'lastname' => 'u.lastname',
                'createdAt' => 'u.createdAt',
                'updatedAt' => 'u.updateAt',
            ],
            'u.disabled',
            'u.id',
            orderFields: ['lastLoginAt' => 'lastLoginAt'],
        );
    }

    /**
     * Vrai si l'adresse est déjà celle d'un autre compte, sans tenir compte de la casse
     * @param string $email
     * @param int|null $excludedId
     * @return bool
     */
    public function isEmailUsed(string $email, ?int $excludedId = null): bool
    {
        $qb = $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('LOWER(u.email) = :email')
            ->setParameter('email', mb_strtolower($email));
        if ($excludedId !== null) {
            $qb->andWhere('u.id <> :id')->setParameter('id', $excludedId);
        }
        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }
}
