<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tag d'une page, libellé dans la langue de contenu, pour l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminPageTag
{
    /**
     * Groupe de sérialisation à ajouter aux groupes de la ressource qui expose les tags de la page
     * @var string
     */
    public const string GROUP = 'admin:page_tag';

    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public int $id,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $label,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $color,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public bool $disabled,
    ) {}
}
