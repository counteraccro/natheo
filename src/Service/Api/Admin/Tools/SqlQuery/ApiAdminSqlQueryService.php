<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Requêtes du gestionnaire SQL lues et enregistrées par l'API d'administration
 */

namespace App\Service\Api\Admin\Tools\SqlQuery;

use App\Dto\Api\Admin\AdminCollectionQuery;
use App\Entity\Admin\System\User;
use App\Entity\Admin\Tools\SqlManager;
use App\Repository\Admin\Tools\SqlManagerRepository;
use App\Service\Api\AppApiService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;

class ApiAdminSqlQueryService extends AppApiService
{
    /**
     * Enregistre une requête active, nommée par défaut quand le nom est vide
     * @param User $user
     * @param string|null $name
     * @param string $query
     * @return SqlManager
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function create(User $user, ?string $name, string $query): SqlManager
    {
        $name = trim((string) $name);
        $sqlManager = (new SqlManager())
            ->setUser($user)
            ->setName(
                $name !== ''
                    ? $name
                    : $this->getTranslator()->trans('sql_manager.api.default_name', domain: 'sql_manager'),
            )
            ->setQuery($query)
            ->setDisabled(false);
        $this->save($sqlManager);
        return $sqlManager;
    }

    /**
     * @param int $id
     * @return SqlManager|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function find(int $id): ?SqlManager
    {
        $sqlManager = $this->findOneById(SqlManager::class, $id);
        return $sqlManager instanceof SqlManager ? $sqlManager : null;
    }

    /**
     * Page de la collection d'administration (voir SqlManagerRepository::getAdminCollection())
     * @param AdminCollectionQuery $query
     * @return Paginator
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getCollection(AdminCollectionQuery $query): Paginator
    {
        /** @var SqlManagerRepository $repository */
        $repository = $this->getRepository(SqlManager::class);
        return $repository->getAdminCollection($query);
    }

    /**
     * Modifie une requête, une valeur null restant inchangée
     * @param SqlManager $sqlManager
     * @param string|null $name
     * @param string|null $query
     * @param bool|null $disabled
     * @return SqlManager
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function update(SqlManager $sqlManager, ?string $name, ?string $query, ?bool $disabled): SqlManager
    {
        if ($name !== null) {
            $sqlManager->setName(trim($name));
        }
        if ($query !== null) {
            $sqlManager->setQuery($query);
        }
        if ($disabled !== null) {
            $sqlManager->setDisabled($disabled);
        }
        $this->save($sqlManager);
        return $sqlManager;
    }

    /**
     * @param SqlManager $sqlManager
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function delete(SqlManager $sqlManager): void
    {
        $this->getEntityManager()->remove($sqlManager);
        $this->getEntityManager()->flush();
    }
}
