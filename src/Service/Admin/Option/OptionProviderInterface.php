<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fournisseur de catégories et d'options, marqué AsOptionProvider
 */

namespace App\Service\Admin\Option;

interface OptionProviderInterface
{
    /**
     * Catégories déclarées par le fournisseur, vide s'il range ses options dans celles d'un autre
     * @return OptionCategory[]
     */
    public function getCategories(): array;

    /**
     * @return OptionDefinition[]
     */
    public function getOptions(): array;
}
