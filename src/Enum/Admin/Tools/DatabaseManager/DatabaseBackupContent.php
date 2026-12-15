<?php

declare(strict_types=1);
/**
 * Contenu d'une sauvegarde de la base ; la valeur est celle lue par le message DumpSql
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Enum\Admin\Tools\DatabaseManager;

use App\Enum\Trait\EnumSlugTrait;

enum DatabaseBackupContent: string
{
    use EnumSlugTrait;

    /**
     * Création des tables, sans les lignes
     */
    case STRUCTURE = 'table';

    /**
     * Lignes des tables, sans leur création
     */
    case DATA = 'data';

    case ALL = 'data_table';
}
