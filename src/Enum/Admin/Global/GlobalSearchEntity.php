<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Types d'éléments de la recherche globale, dans l'ordre d'affichage des résultats
 */

namespace App\Enum\Admin\Global;

use App\Entity\Admin\Content\Carousel\Carousel;
use App\Entity\Admin\Content\Comment\Comment;
use App\Entity\Admin\Content\Faq\Faq;
use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Tag\Tag;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Module\CoreModuleId;
use App\Enum\Trait\EnumSlugTrait;

enum GlobalSearchEntity: string
{
    use EnumSlugTrait;

    case PAGE = 'page';

    case MENU = 'menu';

    case FAQ = 'faq';

    case CAROUSEL = 'carousel';

    case TAG = 'tag';

    case USER = 'user';

    case COMMENT = 'comment';

    case MEDIA = 'media';

    /**
     * Classe de l'entité recherchée
     * @return class-string
     */
    public function getEntityClass(): string
    {
        return match ($this) {
            self::PAGE => Page::class,
            self::MENU => Menu::class,
            self::FAQ => Faq::class,
            self::CAROUSEL => Carousel::class,
            self::TAG => Tag::class,
            self::USER => User::class,
            self::COMMENT => Comment::class,
            self::MEDIA => Media::class,
        };
    }

    /**
     * Module du back-office que l'utilisateur doit voir pour rechercher ce type
     * @return string
     */
    public function getModule(): string
    {
        return match ($this) {
            self::PAGE => CoreModuleId::PAGE->value,
            self::MENU => CoreModuleId::MENU->value,
            self::FAQ => CoreModuleId::FAQ->value,
            self::CAROUSEL => CoreModuleId::CAROUSEL->value,
            self::TAG => CoreModuleId::TAG->value,
            self::USER => CoreModuleId::USER->value,
            self::COMMENT => CoreModuleId::COMMENT->value,
            self::MEDIA => CoreModuleId::MEDIA->value,
        };
    }
}
