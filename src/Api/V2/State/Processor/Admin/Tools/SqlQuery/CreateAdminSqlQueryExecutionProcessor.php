<?php

declare(strict_types=1);
/**
 * Exécution d'une requête du gestionnaire SQL, sans écriture ni journal
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\State\Processor\Admin\Tools\SqlQuery;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use ApiPlatform\Validator\Exception\ValidationException;
use App\Api\V2\Input\Admin\Tools\SqlQuery\CreateSqlQueryExecutionInput;
use App\Api\V2\Resource\Admin\Tools\SqlQuery\AdminSqlQueryExecution;
use App\Service\Api\Admin\Tools\SqlQuery\SqlReadOnlyExecutor;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Exception\DriverException;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;

/**
 * @implements ProcessorInterface<CreateSqlQueryExecutionInput, AdminSqlQueryExecution>
 */
final readonly class CreateAdminSqlQueryExecutionProcessor implements ProcessorInterface
{
    public function __construct(private SqlReadOnlyExecutor $executor) {}

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminSqlQueryExecution
     * @throws ValidationException erreur de la base, son message sur query
     */
    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): AdminSqlQueryExecution {
        $query = (string) $data->query;
        try {
            $result = $this->executor->execute($query);
        } catch (Exception $exception) {
            // Écran réservé au super administrateur : le message de la base l'aide à corriger sa requête
            $message =
                $exception instanceof DriverException
                    ? $exception->getPrevious()?->getMessage() ?? $exception->getMessage()
                    : $exception->getMessage();
            throw new ValidationException(
                new ConstraintViolationList([new ConstraintViolation($message, $message, [], $data, 'query', $query)]),
            );
        }

        $execution = new AdminSqlQueryExecution();
        $execution->columns = $result['columns'];
        $execution->rows = $result['rows'];
        $execution->rowCount = count($result['rows']);
        $execution->truncated = $result['truncated'];
        $execution->duration = $result['duration'];
        return $execution;
    }
}
