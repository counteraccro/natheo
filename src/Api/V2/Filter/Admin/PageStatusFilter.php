<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtre des pages par statut de publication
 */

namespace App\Api\V2\Filter\Admin;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Filter\AbstractEnumSlugFilter;
use App\Enum\Admin\Content\Page\PageStatus;

final class PageStatusFilter extends AbstractEnumSlugFilter
{
    /**
     * Nom du paramètre, status étant déjà pris par l'état actif ou désactivé
     * @var string
     */
    public const string PARAMETER = 'pageStatus';

    /**
     * Valeur demandée, null sans filtre
     * @param Operation $operation
     * @return PageStatus|null
     */
    public static function getValue(Operation $operation): ?PageStatus
    {
        return PageStatus::tryFromSlug(self::getSlug($operation));
    }

    /**
     * @return class-string<PageStatus>
     */
    protected static function getEnum(): string
    {
        return PageStatus::class;
    }

    /**
     * @return string
     */
    protected static function getParameterName(): string
    {
        return self::PARAMETER;
    }
}
