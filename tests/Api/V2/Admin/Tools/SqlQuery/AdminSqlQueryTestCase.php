<?php

declare(strict_types=1);
/**
 * Base des tests des requêtes du gestionnaire SQL
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Api\V2\Admin\Tools\SqlQuery;

use App\Entity\Admin\System\ActionLog;
use App\Entity\Admin\System\User;
use App\Entity\Admin\Tools\SqlManager;
use App\Enum\Admin\System\Option\SystemOption;
use App\Tests\Api\V2\AppApiV2TestCase;

abstract class AdminSqlQueryTestCase extends AppApiV2TestCase
{
    /**
     * En-têtes d'une session back-office d'un nouveau super administrateur
     * @param User|null $user rempli avec le compte créé
     * @return array<string, string>
     */
    protected function superAdminHeaders(?User &$user = null): array
    {
        $user = $this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]);
        return $this->adminSessionHeaders($user);
    }

    /**
     * Requête enregistrée active
     * @param User|null $user
     * @param string $name
     * @param array $customData
     * @return SqlManager
     */
    protected function createQuery(?User $user, string $name, array $customData = []): SqlManager
    {
        return $this->createSqlManager(
            $user,
            array_merge(['name' => $name, 'query' => 'SELECT 1', 'disabled' => false], $customData),
        );
    }

    /**
     * @param bool $allow
     * @return void
     */
    protected function setAllowDelete(bool $allow): void
    {
        $this->setSystemOption(SystemOption::DATA_DELETION, $allow);
    }

    /**
     * Actions du journal du module, de la plus ancienne à la plus récente
     * @return array<int, array{0: string|null, 1: string|null, 2: string|null}>
     */
    protected function logs(): array
    {
        return array_map(
            fn(ActionLog $log) => [$log->getAction(), $log->getResourceId(), $log->getLabel()],
            $this->em->getRepository(ActionLog::class)->findBy(['module' => 'sql_manager'], ['id' => 'ASC']),
        );
    }
}
