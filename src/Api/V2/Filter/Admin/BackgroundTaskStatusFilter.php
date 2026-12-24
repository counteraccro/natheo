<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtre API v2 : état d'une tâche en arrière-plan
 */

namespace App\Api\V2\Filter\Admin;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Filter\AbstractEnumSlugFilter;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskStatus;

final class BackgroundTaskStatusFilter extends AbstractEnumSlugFilter
{
    /**
     * Nom du paramètre déclaré sur les opérations
     * @var string
     */
    public const string PARAMETER = 'state';

    /**
     * Valeur demandée, null sans filtre
     * @param Operation $operation
     * @return BackgroundTaskStatus|null
     */
    public static function getValue(Operation $operation): ?BackgroundTaskStatus
    {
        return BackgroundTaskStatus::tryFromSlug(self::getSlug($operation));
    }

    /**
     * @return class-string<BackgroundTaskStatus>
     */
    protected static function getEnum(): string
    {
        return BackgroundTaskStatus::class;
    }

    /**
     * @return string
     */
    protected static function getParameterName(): string
    {
        return self::PARAMETER;
    }
}
