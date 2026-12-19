<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Entrée du brouillon d'une page publiée : contenu complet, qui remplace le brouillon existant
 */

namespace App\Api\V2\Input\Admin\Content\Page;

use App\Api\V2\Validator\Admin\Content\Page\ValidPageContent;

#[ValidPageContent]
final class PutPageDraftInput extends AbstractPageContentInput {}
