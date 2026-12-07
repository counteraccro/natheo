<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Masquage ou réaffichage du guide de configuration du tableau de bord
 */

namespace App\Api\V2\Input\Admin\Global\Dashboard;

use Symfony\Component\Validator\Constraints as Assert;

final class UpdateSetupGuideInput
{
    #[Assert\NotNull]
    public ?bool $dismissed = null;
}
