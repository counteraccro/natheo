<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtre booléen (true ou false), le nom du paramètre étant celui déclaré sur l'opération
 */

namespace App\Api\V2\Filter\Admin;

use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\FilterInterface;
use ApiPlatform\Metadata\JsonSchemaFilterInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;

final class BooleanFilter implements FilterInterface, JsonSchemaFilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;

    /**
     * @param Parameter $parameter
     * @return array<string, mixed>
     */
    public function getSchema(Parameter $parameter): array
    {
        return ['type' => 'string', 'enum' => ['true', 'false']];
    }

    /**
     * Vrai quand le paramètre $name vaut true
     * @param Operation $operation
     * @param string $name
     * @return bool
     */
    public static function isEnabled(Operation $operation, string $name): bool
    {
        return $operation->getParameters()?->get($name)?->getValue(null) === 'true';
    }

    /**
     * Valeur du paramètre $name, null quand il est absent
     * @param Operation $operation
     * @param string $name
     * @return bool|null
     */
    public static function getValue(Operation $operation, string $name): ?bool
    {
        return match ($operation->getParameters()?->get($name)?->getValue(null)) {
            'true' => true,
            'false' => false,
            default => null,
        };
    }
}
