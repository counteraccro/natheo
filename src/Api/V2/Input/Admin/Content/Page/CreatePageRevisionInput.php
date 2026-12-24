<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Entrée d'une sauvegarde automatique du contenu d'une page
 */

namespace App\Api\V2\Input\Admin\Content\Page;

use ApiPlatform\Metadata\ApiProperty;
use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use Symfony\Component\Validator\Constraints as Assert;

final class CreatePageRevisionInput
{
    /**
     * Page sauvegardée par son IRI, absente pour une page pas encore créée
     */
    public ?AdminPage $page = null;

    #[ApiProperty(required: true)]
    #[Assert\NotNull]
    #[Assert\Valid]
    public ?PageRevisionContentInput $content = null;
}
