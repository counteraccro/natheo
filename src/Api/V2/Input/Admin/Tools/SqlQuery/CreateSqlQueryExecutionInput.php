<?php

declare(strict_types=1);
/**
 * Entrée de l'exécution d'une requête du gestionnaire SQL, enregistrée ou non
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Input\Admin\Tools\SqlQuery;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Validator\Admin\Tools\SqlQuery\ValidSqlQueryInput;
use App\Entity\Admin\Tools\SqlManager;
use Symfony\Component\Validator\Constraints as Assert;

#[ValidSqlQueryInput]
final class CreateSqlQueryExecutionInput
{
    /**
     * Requête de lecture : SELECT, WITH, SHOW, DESCRIBE, DESC ou EXPLAIN, une instruction
     */
    #[ApiProperty(required: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: SqlManager::QUERY_MAX_LENGTH)]
    public ?string $query = '';
}
