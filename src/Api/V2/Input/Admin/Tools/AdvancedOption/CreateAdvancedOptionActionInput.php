<?php

declare(strict_types=1);
/**
 * Entrée d'une action des options avancées
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\Input\Admin\Tools\AdvancedOption;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Admin\Tools\AdvancedOption\AdvancedOptionAction;
use Symfony\Component\Validator\Constraints as Assert;

final class CreateAdvancedOptionActionInput
{
    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => AdvancedOptionAction::class],
        ),
    ]
    #[Assert\NotBlank]
    #[Assert\Choice(callback: [AdvancedOptionAction::class, 'getSlugs'])]
    public ?string $action = null;

    /**
     * Nom de la base, demandé par reset_data et reset_database
     */
    public ?string $confirmation = null;
}
