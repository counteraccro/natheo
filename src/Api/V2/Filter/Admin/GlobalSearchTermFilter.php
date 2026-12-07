<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Terme de la recherche globale, de 2 à 100 caractères
 */

namespace App\Api\V2\Filter\Admin;

use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\FilterInterface;
use ApiPlatform\Metadata\JsonSchemaFilterInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;

final class GlobalSearchTermFilter implements FilterInterface, JsonSchemaFilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;

    /**
     * Nom du paramètre déclaré sur les opérations
     * @var string
     */
    public const string PARAMETER = 'q';

    /**
     * Longueur minimale du terme
     * @var int
     */
    public const int MIN_LENGTH = 2;

    /**
     * Longueur maximale du terme
     * @var int
     */
    public const int MAX_LENGTH = 100;

    /**
     * @param Parameter $parameter
     * @return array<string, mixed>
     */
    public function getSchema(Parameter $parameter): array
    {
        return ['type' => 'string', 'minLength' => self::MIN_LENGTH, 'maxLength' => self::MAX_LENGTH];
    }

    /**
     * Terme demandé, sans les espaces du début et de la fin
     * @param Operation $operation
     * @return string
     */
    public static function getValue(Operation $operation): string
    {
        $value = $operation->getParameters()?->get(self::PARAMETER)?->getValue(null);
        return is_string($value) ? trim($value) : '';
    }
}
