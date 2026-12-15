<?php

declare(strict_types=1);
/**
 * Modification d'une requête du gestionnaire SQL
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\State\Processor\Admin\Tools\SqlQuery;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\Tools\SqlQuery\UpdateSqlQueryInput;
use App\Api\V2\Resource\Admin\Tools\SqlQuery\AdminSqlQuery;

/**
 * @extends AbstractAdminSqlQueryProcessor<UpdateSqlQueryInput, AdminSqlQuery>
 */
final class UpdateAdminSqlQueryProcessor extends AbstractAdminSqlQueryProcessor
{
    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminSqlQuery
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminSqlQuery
    {
        $sqlManager = $this->sqlQueryProvider->find($uriVariables);
        foreach ($this->getUpdateAttributes($data, (bool) $sqlManager->isDisabled()) as $attribute) {
            $this->denyUnlessGranted($attribute, $sqlManager);
        }
        $sqlManager = $this->sqlQueryService->update($sqlManager, $data->name, $data->query, $data->disabled);
        return $this->sqlQueryProvider->map($sqlManager);
    }
}
