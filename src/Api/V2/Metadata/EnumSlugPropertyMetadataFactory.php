<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Schéma des propriétés dont les valeurs, seules ou en liste, sont les slugs d'un enum (extraProperties « enum_slugs »)
 */

namespace App\Api\V2\Metadata;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\Property\Factory\PropertyMetadataFactoryInterface;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
use Symfony\Component\DependencyInjection\Attribute\AutowireDecorated;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\Type\CollectionType;

#[AsDecorator(decorates: 'api_platform.metadata.property.metadata_factory')]
final readonly class EnumSlugPropertyMetadataFactory implements PropertyMetadataFactoryInterface
{
    /**
     * Clé d'extraProperties qui porte la classe de l'enum, dont les cas exposent getSlug()
     * @var string
     */
    public const string EXTRA_PROPERTY = 'enum_slugs';

    /**
     * Clé d'extraProperties qui porte le nom d'une méthode statique de l'enum renvoyant les seuls cas admis
     * @var string
     */
    public const string EXTRA_CASES = 'enum_slug_cases';

    /**
     * Clé d'extraProperties qui, à true, expose la valeur des cas d'un enum à valeurs au lieu de leur slug
     * @var string
     */
    public const string EXTRA_VALUES = 'enum_values';

    public function __construct(#[AutowireDecorated] private PropertyMetadataFactoryInterface $decorated) {}

    /**
     * @param string $resourceClass
     * @param string $property
     * @param array $options
     * @return ApiProperty
     */
    public function create(string $resourceClass, string $property, array $options = []): ApiProperty
    {
        $metadata = $this->decorated->create($resourceClass, $property, $options);
        $extra = $metadata->getExtraProperties();
        $enum = $extra[self::EXTRA_PROPERTY] ?? null;
        $values = ($extra[self::EXTRA_VALUES] ?? false) === true;
        if (
            !is_string($enum) ||
            !enum_exists($enum) ||
            !($values ? is_subclass_of($enum, \BackedEnum::class) : method_exists($enum, 'getSlug'))
        ) {
            return $metadata;
        }

        $method = $extra[self::EXTRA_CASES] ?? 'cases';
        $slugs = array_map(fn(\UnitEnum $case) => $values ? $case->value : $case->getSlug(), $enum::$method());
        if ($metadata->getNativeType()?->isSatisfiedBy(fn(Type $type) => $type instanceof CollectionType) ?? false) {
            return $metadata->withSchema(['type' => 'array', 'items' => ['type' => 'string', 'enum' => $slugs]]);
        }
        // Une sortie toujours présente peut valoir null ; une entrée nullable signifie seulement « absente »
        if ($metadata->isRequired() && ($metadata->getNativeType()?->isNullable() ?? false)) {
            return $metadata->withSchema(['type' => ['string', 'null'], 'enum' => [...$slugs, null]]);
        }
        return $metadata->withSchema(['type' => 'string', 'enum' => $slugs]);
    }
}
