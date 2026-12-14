<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Filtre API v2 d'administration : valeur exacte d'un champ technique (lettres, chiffres, _ . -)
 */

namespace App\Api\V2\Filter\Admin;

use ApiPlatform\Metadata\BackwardCompatibleFilterDescriptionTrait;
use ApiPlatform\Metadata\FilterInterface;
use ApiPlatform\Metadata\JsonSchemaFilterInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Parameter;

final class KeywordFilter implements FilterInterface, JsonSchemaFilterInterface
{
    use BackwardCompatibleFilterDescriptionTrait;

    /**
     * Caractères acceptés, (?!\n) refuse le saut de ligne final que $ laisse passer en PCRE
     * @var string
     */
    private const string PATTERN = '^[A-Za-z0-9_.-]+$(?!\n)';

    /**
     * @param Parameter $parameter
     * @return array<string, mixed>
     */
    public function getSchema(Parameter $parameter): array
    {
        return ['type' => 'string', 'pattern' => self::PATTERN, 'maxLength' => 100];
    }

    /**
     * Valeur demandée dans le paramètre $name, null sans filtre
     * @param Operation $operation
     * @param string $name
     * @return string|null
     */
    public static function getValue(Operation $operation, string $name): ?string
    {
        $value = $operation->getParameters()?->get($name)?->getValue(null);
        return is_string($value) && preg_match('/' . self::PATTERN . '/', $value) === 1 ? $value : null;
    }
}
