<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtre des médias par type, valeurs lues dans MediaType
 */

namespace App\Api\V2\Filter\Admin;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Filter\AbstractEnumSlugFilter;
use App\Enum\Admin\Content\Media\MediaType;

final class MediaTypeFilter extends AbstractEnumSlugFilter
{
    /**
     * Nom du paramètre déclaré sur les opérations
     * @var string
     */
    public const string PARAMETER = 'type';

    /**
     * Type demandé, null sans filtre
     * @param Operation $operation
     * @return MediaType|null
     */
    public static function getValue(Operation $operation): ?MediaType
    {
        return MediaType::tryFromSlug(self::getSlug($operation));
    }

    /**
     * @return class-string<MediaType>
     */
    protected static function getEnum(): string
    {
        return MediaType::class;
    }

    /**
     * @return string
     */
    protected static function getParameterName(): string
    {
        return self::PARAMETER;
    }
}
