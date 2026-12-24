<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Titre, slug et, dans la lecture d'une page, métas d'une page dans une langue, pour l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminPageTranslation
{
    /**
     * Groupe de sérialisation à ajouter aux groupes de la ressource qui expose les traductions de la page
     * @var string
     */
    public const string GROUP = 'admin:page_translation';

    /**
     * Groupe de sérialisation des métas, ajouté par la lecture d'une page
     * @var string
     */
    public const string GROUP_METAS = 'admin:page_translation_metas';

    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $locale,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $title,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $slug,
        #[Groups([self::GROUP_METAS])] #[
            ApiProperty(required: true, genId: false),
        ]
        public ?AdminPageMetas $metas = null,
    ) {}
}
