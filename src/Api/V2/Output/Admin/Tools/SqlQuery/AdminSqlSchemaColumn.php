<?php

declare(strict_types=1);
/**
 * Colonne d'une table proposée à la saisie d'une requête
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Output\Admin\Tools\SqlQuery;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminSqlSchemaColumn
{
    /**
     * @param string $name
     * @param string $type type SQL de la base (varchar(255), int, timestamp…)
     */
    public function __construct(
        #[Groups(['admin_sql_query_schema:read'])] #[ApiProperty(required: true)] public string $name,
        #[Groups(['admin_sql_query_schema:read'])] #[ApiProperty(required: true)] public string $type,
    ) {}
}
