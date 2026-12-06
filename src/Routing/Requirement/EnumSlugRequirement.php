<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Requirement de route qui accepte les slugs des cas d'un enum utilisant EnumSlugTrait
 */

namespace App\Routing\Requirement;

final readonly class EnumSlugRequirement implements \Stringable
{
    /**
     * @param class-string $enum enum utilisant EnumSlugTrait
     * @param bool $allowEmpty accepte aussi une valeur vide
     */
    public function __construct(private string $enum, private bool $allowEmpty = false) {}

    public function __toString(): string
    {
        $slugs = array_map(fn(string $slug) => preg_quote($slug, '#'), $this->enum::getSlugs());
        return ($this->allowEmpty ? '|' : '') . implode('|', $slugs);
    }
}
