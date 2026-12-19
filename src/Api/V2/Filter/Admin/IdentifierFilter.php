<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtre exact sur l'identifiant d'un élément lié, le nom du paramètre étant celui déclaré sur l'opération
 */

namespace App\Api\V2\Filter\Admin;

use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\FilterInterface;
use ApiPlatform\Metadata\JsonSchemaFilterInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;

final class IdentifierFilter implements FilterInterface, JsonSchemaFilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;

    /**
     * @param Parameter $parameter
     * @return array<string, mixed>
     */
    public function getSchema(Parameter $parameter): array
    {
        return ['type' => 'integer', 'minimum' => 1];
    }

    /**
     * Identifiant demandé dans le paramètre $name, null sans filtre
     * @param Operation $operation
     * @param string $name
     * @return int|null
     */
    public static function getValue(Operation $operation, string $name): ?int
    {
        $value = $operation->getParameters()?->get($name)?->getValue(null);
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }
}
