<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtre API v2 : groupe de niveaux des lignes d'un fichier de log
 */

namespace App\Api\V2\Filter\Admin;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Filter\AbstractEnumSlugFilter;
use App\Enum\Admin\System\Log\LogLevelGroup;

final class LogLevelGroupFilter extends AbstractEnumSlugFilter
{
    /**
     * Nom du paramètre déclaré sur les opérations
     * @var string
     */
    public const string PARAMETER = 'level';

    /**
     * Groupe demandé, null sans filtre
     * @param Operation $operation
     * @return LogLevelGroup|null
     */
    public static function getValue(Operation $operation): ?LogLevelGroup
    {
        return LogLevelGroup::tryFromSlug(self::getSlug($operation));
    }

    /**
     * @return class-string<LogLevelGroup>
     */
    protected static function getEnum(): string
    {
        return LogLevelGroup::class;
    }

    /**
     * @return string
     */
    protected static function getParameterName(): string
    {
        return self::PARAMETER;
    }
}
