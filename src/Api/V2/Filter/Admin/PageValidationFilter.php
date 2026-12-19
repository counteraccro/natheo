<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtre des pages par état de la validation
 */

namespace App\Api\V2\Filter\Admin;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Filter\AbstractEnumSlugFilter;
use App\Enum\Admin\Content\Page\PageValidationStatus;

final class PageValidationFilter extends AbstractEnumSlugFilter
{
    /**
     * Nom du paramètre déclaré sur les opérations
     * @var string
     */
    public const string PARAMETER = 'validation';

    /**
     * Valeur demandée, null sans filtre
     * @param Operation $operation
     * @return PageValidationStatus|null
     */
    public static function getValue(Operation $operation): ?PageValidationStatus
    {
        return PageValidationStatus::tryFromSlug(self::getSlug($operation));
    }

    /**
     * @return class-string<PageValidationStatus>
     */
    protected static function getEnum(): string
    {
        return PageValidationStatus::class;
    }

    /**
     * @return string
     */
    protected static function getParameterName(): string
    {
        return self::PARAMETER;
    }
}
