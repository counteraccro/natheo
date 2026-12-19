<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Entrée d'une décision sur la validation d'une page
 */

namespace App\Api\V2\Input\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Enum\Admin\Content\Page\PageValidationDecision;
use Symfony\Component\Validator\Constraints as Assert;

final class CreatePageValidationInput
{
    /**
     * Longueur maximale du motif d'un refus
     * @var int
     */
    public const int REASON_MAX_LENGTH = 1000;

    /**
     * Page concernée, par son IRI
     */
    #[ApiProperty(required: true)]
    #[Assert\NotNull]
    public ?AdminPage $page = null;

    #[
        ApiProperty(
            required: true,
            extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageValidationDecision::class],
        ),
    ]
    #[Assert\NotBlank]
    #[Assert\Choice(callback: [PageValidationDecision::class, 'getSlugs'])]
    public string $decision = '';

    /**
     * Motif d'un refus
     */
    #[Assert\Length(max: self::REASON_MAX_LENGTH)]
    public ?string $reason = null;
}
