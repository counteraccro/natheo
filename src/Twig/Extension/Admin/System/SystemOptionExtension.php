<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture des options système dans les gabarits Twig
 */

namespace App\Twig\Extension\Admin\System;

use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Admin\Option\SystemOptions;
use Twig\Attribute\AsTwigFunction;

final readonly class SystemOptionExtension
{
    public function __construct(private SystemOptions $systemOptions) {}

    /**
     * Valeur d'une option système, texte de la langue par défaut pour une option traduisible
     * @param string $id clé de l'option (site_name)
     * @return bool|string
     */
    #[AsTwigFunction('system_option')]
    public function getValue(string $id): bool|string
    {
        return $this->systemOptions->get(SystemOption::from($id));
    }
}
