<?php

declare(strict_types=1);
/**
 * Refuse une requête du gestionnaire SQL qui ne serait pas exécutable en lecture seule
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Validator\Admin\Tools\SqlQuery;

use App\Api\V2\Input\Admin\Tools\SqlQuery\CreateSqlQueryExecutionInput;
use App\Api\V2\Input\Admin\Tools\SqlQuery\CreateSqlQueryInput;
use App\Api\V2\Input\Admin\Tools\SqlQuery\UpdateSqlQueryInput;
use App\Api\V2\Validator\AbstractTranslatedInputValidator;
use App\Service\Api\Admin\Tools\SqlQuery\SqlStatementChecker;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

final class ValidSqlQueryInputValidator extends AbstractTranslatedInputValidator
{
    public function __construct(private readonly SqlStatementChecker $checker) {}

    /**
     * @param mixed $value
     * @param Constraint $constraint
     * @return void
     */
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!($constraint instanceof ValidSqlQueryInput)) {
            throw new UnexpectedTypeException($constraint, ValidSqlQueryInput::class);
        }
        if (
            !($value instanceof CreateSqlQueryInput) &&
            !($value instanceof UpdateSqlQueryInput) &&
            !($value instanceof CreateSqlQueryExecutionInput)
        ) {
            return;
        }
        if ($value->query === null || trim($value->query) === '') {
            return;
        }
        $error = $this->checker->check($value->query);
        if ($error !== null) {
            $this->addViolation($error, 'query');
        }
    }
}
