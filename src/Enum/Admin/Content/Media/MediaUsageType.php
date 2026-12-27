<?php

declare(strict_types=1);
/**
 * Endroits où un média est utilisé
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Enum\Admin\Content\Media;

use App\Enum\Trait\EnumSlugTrait;

enum MediaUsageType: string
{
    use EnumSlugTrait;

    case PAGE_HEADER = 'page_header';

    case PAGE_TEXT = 'page_text';

    case PAGE_DRAFT = 'page_draft';

    case FAQ_TEXT = 'faq_text';

    case CAROUSEL = 'carousel';
}
