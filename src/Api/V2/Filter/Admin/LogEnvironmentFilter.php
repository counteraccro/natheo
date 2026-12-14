<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtre API v2 : environnement Symfony d'un fichier de log (dev, prod, test…)
 */

namespace App\Api\V2\Filter\Admin;

use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\FilterInterface;
use ApiPlatform\Metadata\JsonSchemaFilterInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;

final class LogEnvironmentFilter implements FilterInterface, JsonSchemaFilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;

    /**
     * Nom du paramètre déclaré sur les opérations
     * @var string
     */
    public const string PARAMETER = 'environment';

    /**
     * @param Parameter $parameter
     * @return array<string, mixed>
     */
    public function getSchema(Parameter $parameter): array
    {
        return ['type' => 'string', 'pattern' => '^[a-z]+$', 'maxLength' => 20];
    }

    /**
     * Environnement demandé, null sans filtre
     * @param Operation $operation
     * @return string|null
     */
    public static function getValue(Operation $operation): ?string
    {
        $value = $operation->getParameters()?->get(self::PARAMETER)?->getValue(null);
        return is_string($value) && preg_match('/^[a-z]+$/', $value) === 1 ? $value : null;
    }
}
