<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture des options système dans les gabarits Twig
 */

namespace App\Twig\Extension\Admin\System;

use App\Enum\Admin\System\Option\OptionScope;
use App\Service\Admin\Option\OptionRegistry;
use App\Service\Admin\Option\SystemOptions;
use Twig\Attribute\AsTwigFunction;

final readonly class SystemOptionExtension
{
    public function __construct(private SystemOptions $systemOptions, private OptionRegistry $registry) {}

    /**
     * Valeur d'une option système déclarée par le cœur ou un projet, texte de la langue par défaut pour une option
     * traduisible
     * @param string $id clé de l'option (site_name)
     * @return bool|string
     * @throws \InvalidArgumentException si aucune option système ne porte cette clé
     */
    #[AsTwigFunction('system_option')]
    public function getValue(string $id): bool|string
    {
        $definition =
            $this->registry->find(OptionScope::SYSTEM, $id) ??
            throw new \InvalidArgumentException(sprintf('Option système « %s » inconnue', $id));
        return $this->systemOptions->get($definition->key);
    }
}
