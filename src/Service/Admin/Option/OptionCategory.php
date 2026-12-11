<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Catégorie d'options, une entrée de la navigation de l'écran des options
 */

namespace App\Service\Admin\Option;

use App\Enum\Admin\System\Option\OptionScope;
use Symfony\Component\Translation\TranslatableMessage;

final readonly class OptionCategory
{
    /**
     * @param string $id identifiant, unique dans sa portée
     * @param OptionScope $scope
     * @param TranslatableMessage $title écrit avec t() pour que translation:extract trouve sa clé
     * @param TranslatableMessage $description écrite avec t()
     * @param string $icon nom d'icône de UiIcon
     * @param int $position ordre parmi les catégories de la même portée
     */
    public function __construct(
        public string $id,
        public OptionScope $scope,
        public TranslatableMessage $title,
        public TranslatableMessage $description,
        public string $icon,
        public int $position,
    ) {}
}
