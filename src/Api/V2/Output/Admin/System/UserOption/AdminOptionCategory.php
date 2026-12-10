<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Catégorie d'une option, avec son titre et sa description traduits
 */

namespace App\Api\V2\Output\Admin\System\UserOption;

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
     * @param string $id identifiant de la catégorie (interface)
     * @param string $title
     * @param string|null $description
     */
    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $id,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $title,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public ?string $description,
    ) {}
}
