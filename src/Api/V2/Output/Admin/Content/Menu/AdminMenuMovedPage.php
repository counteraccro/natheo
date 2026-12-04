<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Page rattachée au menu qui a quitté un autre menu de la même position, pour l'API d'administration
 */

namespace App\Api\V2\Output\Admin\Content\Menu;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Output\Admin\Content\Page\AdminPageMenu;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class AdminMenuMovedPage
{
    /**
     * Groupe de sérialisation à ajouter aux groupes de l'opération qui renvoie les pages déplacées
     * @var string
     */
    public const string GROUP = 'admin:menu_moved_page';

    /**
     * @param int $id
     * @param string $title titre dans la langue de contenu, à défaut dans la langue par défaut du site
     * @param AdminPageMenu $menu menu que la page affichait
     */
    public function __construct(
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public int $id,
        #[Groups([self::GROUP])] #[ApiProperty(required: true)] public string $title,
        #[Groups([self::GROUP])] #[ApiProperty(required: true, genId: false)] public AdminPageMenu $menu,
    ) {}
}
