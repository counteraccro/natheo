<?php

declare(strict_types=1);
/**
 * Entrée de l'enregistrement d'une requête du gestionnaire SQL
 * @author Gourdon Aymeric
 * @version 1.1
 */

namespace App\Api\V2\Input\Admin\Tools\SqlQuery;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Validator\Admin\Tools\SqlQuery\ValidSqlQueryInput;
use App\Entity\Admin\Tools\SqlManager;
use Symfony\Component\Validator\Constraints as Assert;

#[ValidSqlQueryInput]
final class CreateSqlQueryInput
{
    /**
     * Nom de la requête, un nom par défaut s'il est absent ou vide
     */
    #[Assert\Length(max: SqlManager::NAME_MAX_LENGTH)]
    public ?string $name = null;

    /**
     * Requête de lecture : SELECT, WITH, SHOW, DESCRIBE, DESC ou EXPLAIN, une instruction
     */
    #[ApiProperty(required: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: SqlManager::QUERY_MAX_LENGTH)]
    public ?string $query = '';
}
