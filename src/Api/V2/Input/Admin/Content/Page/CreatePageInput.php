<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Entrée de la création d'une page, toujours en brouillon
 */

namespace App\Api\V2\Input\Admin\Content\Page;

use App\Api\V2\Validator\Admin\Content\Page\ValidPageContent;

#[ValidPageContent]
final class CreatePageInput extends AbstractPageContentInput {}
