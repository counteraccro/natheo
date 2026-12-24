<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Catégorie d'une option, exposée avec l'option
 */

namespace App\Api\V2\Output\Admin\Global\Option;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminOptionCategory
{
    /**
     * Groupe de sérialisation à ajouter aux groupes de la ressource qui expose sa catégorie
     * @var string
     */
    public const string GROUP = 'admin:option_category';

    /**
     * @param string $id identifiant de la catégorie (site)
     * @param string $title
     * @param string $description
     * @param string $icon nom d'icône de UiIcon
     * @param int $position ordre parmi les catégories
     */
    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $id,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $title,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $description,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $icon,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public int $position,
    ) {}
}
