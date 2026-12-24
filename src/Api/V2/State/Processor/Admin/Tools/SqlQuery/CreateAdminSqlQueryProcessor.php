<?php

declare(strict_types=1);
/**
 * Enregistrement d'une requête du gestionnaire SQL
 * @author Gourdon Aymeric
 * @version 1.1
 */

namespace App\Api\V2\State\Processor\Admin\Tools\SqlQuery;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\Tools\SqlQuery\CreateSqlQueryInput;
use App\Api\V2\Resource\Admin\Tools\SqlQuery\AdminSqlQuery;
use App\Api\V2\Security\CurrentUserResolver;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * @extends AbstractAdminSqlQueryProcessor<CreateSqlQueryInput, AdminSqlQuery>
 */
final class CreateAdminSqlQueryProcessor extends AbstractAdminSqlQueryProcessor
{
    private CurrentUserResolver $currentUser;

    /**
     * @param CurrentUserResolver $currentUser
     * @return void
     */
    #[Required]
    public function setCurrentUser(CurrentUserResolver $currentUser): void
    {
        $this->currentUser = $currentUser;
    }

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminSqlQuery
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminSqlQuery
    {
        $user = $this->currentUser->requireSession()->getUser();
        $sqlManager = $this->sqlQueryService->create($user, $data->name, (string) $data->query);
        return $this->sqlQueryProvider->map($sqlManager);
    }
}
