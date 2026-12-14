<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtre API v2 : canal d'un fichier de log
 */

namespace App\Api\V2\Filter\Admin;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Filter\AbstractEnumSlugFilter;
use App\Enum\Admin\System\Log\LogChannel;

final class LogChannelFilter extends AbstractEnumSlugFilter
{
    /**
     * Nom du paramètre déclaré sur les opérations
     * @var string
     */
    public const string PARAMETER = 'channel';

    /**
     * Canal demandé, null sans filtre
     * @param Operation $operation
     * @return LogChannel|null
     */
    public static function getValue(Operation $operation): ?LogChannel
    {
        return LogChannel::tryFromSlug(self::getSlug($operation));
    }

    /**
     * @return class-string<LogChannel>
     */
    protected static function getEnum(): string
    {
        return LogChannel::class;
    }

    /**
     * @return string
     */
    protected static function getParameterName(): string
    {
        return self::PARAMETER;
    }
}
