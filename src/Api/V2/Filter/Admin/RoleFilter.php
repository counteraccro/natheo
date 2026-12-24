<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtre des utilisateurs d'administration par rôle, valeurs lues dans Role
 */

namespace App\Api\V2\Filter\Admin;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Filter\AbstractEnumSlugFilter;
use App\Enum\Admin\System\User\Role;

final class RoleFilter extends AbstractEnumSlugFilter
{
    /**
     * Nom du paramètre déclaré sur les opérations
     * @var string
     */
    public const string PARAMETER = 'role';

    /**
     * Rôle demandé, null sans filtre
     * @param Operation $operation
     * @return Role|null
     */
    public static function getValue(Operation $operation): ?Role
    {
        return Role::tryFromSlug(self::getSlug($operation));
    }

    /**
     * @return class-string<Role>
     */
    protected static function getEnum(): string
    {
        return Role::class;
    }

    /**
     * @return string
     */
    protected static function getParameterName(): string
    {
        return self::PARAMETER;
    }
}
