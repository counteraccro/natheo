<?php

declare(strict_types=1);
/**
 * Suppression d'une requête du gestionnaire SQL, active ou désactivée
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\State\Processor\Admin\Tools\SqlQuery;

use ApiPlatform\Metadata\Operation;
use App\Security\Voter\ContentVoter;

/**
 * @extends AbstractAdminSqlQueryProcessor<mixed, null>
 */
final class DeleteAdminSqlQueryProcessor extends AbstractAdminSqlQueryProcessor
{
    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return null
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): null
    {
        $sqlManager = $this->sqlQueryProvider->find($uriVariables);
        $this->denyUnlessGranted(ContentVoter::DELETE, $sqlManager);
        $this->sqlQueryService->delete($sqlManager);
        return null;
    }
}
