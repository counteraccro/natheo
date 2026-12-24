<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Entrée de la publication d'une page
 */

namespace App\Api\V2\Input\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use Symfony\Component\Validator\Constraints as Assert;

final class CreatePagePublicationInput
{
    /**
     * Page à publier, par son IRI
     */
    #[ApiProperty(required: true)]
    #[Assert\NotNull]
    public ?AdminPage $page = null;
}
