<?php

declare(strict_types=1);
/**
 * Table de la base proposée à la saisie d'une requête, avec ses colonnes
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Output\Admin\Tools\SqlQuery;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminSqlSchemaTable
{
    /**
     * @param string $name
     * @param AdminSqlSchemaColumn[] $columns dans l'ordre de la table
     */
    public function __construct(
        #[Groups(['admin_sql_query_schema:read'])] #[ApiProperty(required: true)] public string $name,
        #[Groups(['admin_sql_query_schema:read']), ApiProperty(required: true, genId: false)] public array $columns,
    ) {}
}
