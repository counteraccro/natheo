<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Bloc d'une page placé dans un emplacement de sa mise en page, pour l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Metadata\EnumSlugPropertyMetadataFactory;
use App\Enum\Admin\Content\Page\PageContentType;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminPageBlock
{
    /**
     * Groupe de sérialisation du contenu d'une page : blocs, commentaires
     * @var string
     */
    public const string GROUP = 'admin:page_content';

    /**
     * @param int|null $id null pour un bloc pas encore enregistré
     * @param int $slot emplacement dans la mise en page, de 1 à PageRender::getBlockCount()
     * @param string $type slug de PageContentType
     * @param AdminPageTextBlock|AdminPageFaqBlock|AdminPageListingBlock|AdminPageCarouselBlock $content selon
     *   le type
     */
    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public ?int $id,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public int $slot,
        #[
            Groups([self::GROUP]),
            ApiProperty(
                required: true,
                extraProperties: [EnumSlugPropertyMetadataFactory::EXTRA_PROPERTY => PageContentType::class],
            ),
        ]
        public string $type,
        #[Groups([self::GROUP])] #[
            ApiProperty(required: true, genId: false),
        ]
        public AdminPageTextBlock|AdminPageFaqBlock|AdminPageListingBlock|AdminPageCarouselBlock $content,
    ) {}
}
