<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtre des tokens d'API par type, valeurs lues dans ApiTokenScope
 */

namespace App\Api\V2\Filter\Admin;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Filter\AbstractEnumSlugFilter;
use App\Enum\Admin\System\ApiToken\ApiTokenScope;

final class ApiTokenScopeFilter extends AbstractEnumSlugFilter
{
    /**
     * Nom du paramètre déclaré sur les opérations
     * @var string
     */
    public const string PARAMETER = 'scope';

    /**
     * Type demandé, null sans filtre
     * @param Operation $operation
     * @return ApiTokenScope|null
     */
    public static function getValue(Operation $operation): ?ApiTokenScope
    {
        return ApiTokenScope::tryFromSlug(self::getSlug($operation));
    }

    /**
     * @return class-string<ApiTokenScope>
     */
    protected static function getEnum(): string
    {
        return ApiTokenScope::class;
    }

    /**
     * @return string
     */
    protected static function getParameterName(): string
    {
        return self::PARAMETER;
    }
}
