<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Métas d'une page dans une langue, en écriture
 */

namespace App\Api\V2\Input\Admin\Content\Page;

final class PageMetasInput
{
    public string $description = '';

    public string $keywords = '';

    public string $author = '';

    public string $copyright = '';
}
