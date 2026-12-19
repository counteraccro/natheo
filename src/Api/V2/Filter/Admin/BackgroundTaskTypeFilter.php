<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtre API v2 : nature d'une tâche en arrière-plan
 */

namespace App\Api\V2\Filter\Admin;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Filter\AbstractEnumSlugFilter;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskType;

final class BackgroundTaskTypeFilter extends AbstractEnumSlugFilter
{
    /**
     * Nom du paramètre déclaré sur les opérations
     * @var string
     */
    public const string PARAMETER = 'type';

    /**
     * Valeur demandée, null sans filtre
     * @param Operation $operation
     * @return BackgroundTaskType|null
     */
    public static function getValue(Operation $operation): ?BackgroundTaskType
    {
        return BackgroundTaskType::tryFromSlug(self::getSlug($operation));
    }

    /**
     * @return class-string<BackgroundTaskType>
     */
    protected static function getEnum(): string
    {
        return BackgroundTaskType::class;
    }

    /**
     * @return string
     */
    protected static function getParameterName(): string
    {
        return self::PARAMETER;
    }
}
