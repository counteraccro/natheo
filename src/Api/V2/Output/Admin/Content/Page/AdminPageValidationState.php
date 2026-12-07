<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * État de la validation d'une page : statut, auteur et date de la soumission, motif du refus
 */

namespace App\Api\V2\Output\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Enum\Admin\Content\Page\PageValidationStatus;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminPageValidationState
{
    /**
     * @param string $status slug de PageValidationStatus
     * @param AdminAuthor|null $user auteur de la soumission
     * @param string|null $at date de la soumission
     * @param string|null $comment motif du refus
     */
    public function __construct(
        #[
            Groups(['admin_page:read', 'admin_page:list']),
            ApiProperty(
                required: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageValidationStatus::class],
            ),
        ]
        public string $status,
        #[Groups(['admin_page:read', 'admin_page:list'])] #[
            ApiProperty(required: true, genId: false),
        ]
        public ?AdminAuthor $user,
        #[Groups(['admin_page:read', 'admin_page:list'])] #[ApiProperty(required: true)] public ?string $at,
        #[Groups(['admin_page:read', 'admin_page:list'])] #[ApiProperty(required: true)] public ?string $comment,
    ) {}
}
