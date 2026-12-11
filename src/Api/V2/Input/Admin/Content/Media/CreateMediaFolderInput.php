<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Données de création d'un dossier de la médiathèque
 */

namespace App\Api\V2\Input\Admin\Content\Media;

use App\Api\V2\Resource\Admin\Content\Media\AdminMediaFolder;
use App\Api\V2\Validator\Admin\Content\Media\ValidMediaFolderInput;

#[ValidMediaFolderInput]
final class CreateMediaFolderInput
{
    public string $name = '';

    /**
     * Dossier parent par son IRI, racine si null
     */
    public ?AdminMediaFolder $parent = null;
}
