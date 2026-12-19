<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Événement envoyé après l'enregistrement d'une option système
 */

namespace App\Service\Admin\Option;

final readonly class OptionChangedEvent
{
    /**
     * @param OptionDefinition $definition
     * @param bool|string|array<string, string> $previous valeur avant l'enregistrement
     * @param bool|string|array<string, string> $value valeur enregistrée
     */
    public function __construct(
        public OptionDefinition $definition,
        public bool|string|array $previous,
        public bool|string|array $value,
    ) {}
}
