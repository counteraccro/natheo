<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtre API v2 : état des traductions (non traduites, modifiées, orphelines)
 */

namespace App\Api\V2\Filter\Admin;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Filter\AbstractEnumSlugFilter;
use App\Enum\Admin\System\Translation\TranslationMessageState;

final class TranslationMessageStateFilter extends AbstractEnumSlugFilter
{
    /**
     * Nom du paramètre déclaré sur les opérations
     * @var string
     */
    public const string PARAMETER = 'state';

    /**
     * État demandé, null sans filtre
     * @param Operation $operation
     * @return TranslationMessageState|null
     */
    public static function getValue(Operation $operation): ?TranslationMessageState
    {
        return TranslationMessageState::tryFromSlug(self::getSlug($operation));
    }

    /**
     * @return class-string<TranslationMessageState>
     */
    protected static function getEnum(): string
    {
        return TranslationMessageState::class;
    }

    /**
     * @return string
     */
    protected static function getParameterName(): string
    {
        return self::PARAMETER;
    }
}
