<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtre exact des pages par slug dans la langue de contenu
 */

namespace App\Api\V2\Filter\Admin;

use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\FilterInterface;
use ApiPlatform\Metadata\JsonSchemaFilterInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;

final class PageSlugFilter implements FilterInterface, JsonSchemaFilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;

    /**
     * Nom du paramètre déclaré sur les opérations
     * @var string
     */
    public const string PARAMETER = 'slug';

    /**
     * @param Parameter $parameter
     * @return array<string, mixed>
     */
    public function getSchema(Parameter $parameter): array
    {
        return ['type' => 'string', 'minLength' => 1, 'maxLength' => 255];
    }

    /**
     * Slug demandé, null sans filtre
     * @param Operation $operation
     * @return string|null
     */
    public static function getValue(Operation $operation): ?string
    {
        $value = $operation->getParameters()?->get(self::PARAMETER)?->getValue(null);
        return is_string($value) && $value !== '' ? $value : null;
    }
}
