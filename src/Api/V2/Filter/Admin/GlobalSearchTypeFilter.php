<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Type d'éléments de la recherche globale, valeurs lues dans GlobalSearchEntity
 */

namespace App\Api\V2\Filter\Admin;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Filter\AbstractEnumSlugFilter;
use App\Enum\Admin\Global\GlobalSearchEntity;

final class GlobalSearchTypeFilter extends AbstractEnumSlugFilter
{
    /**
     * Nom du paramètre déclaré sur les opérations
     * @var string
     */
    public const string PARAMETER = 'type';

    /**
     * Type demandé, null si absent
     * @param Operation $operation
     * @return GlobalSearchEntity|null
     */
    public static function getValue(Operation $operation): ?GlobalSearchEntity
    {
        return GlobalSearchEntity::tryFromSlug(self::getSlug($operation));
    }

    /**
     * @return class-string<GlobalSearchEntity>
     */
    protected static function getEnum(): string
    {
        return GlobalSearchEntity::class;
    }

    /**
     * @return string
     */
    protected static function getParameterName(): string
    {
        return self::PARAMETER;
    }
}
