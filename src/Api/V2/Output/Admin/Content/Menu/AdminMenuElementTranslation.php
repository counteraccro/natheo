<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Libellé et lien externe d'un élément de menu dans une langue, pour l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Menu;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminMenuElementTranslation
{
    /**
     * Groupe de sérialisation à ajouter aux groupes de la ressource qui expose les traductions de l'élément
     * @var string
     */
    public const string GROUP = 'admin:menu_element_translation';

    /**
     * @param string $locale
     * @param string $label
     * @param string|null $url lien externe, null pour un élément lié à une page
     */
    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $locale,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $label,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public ?string $url,
    ) {}
}
