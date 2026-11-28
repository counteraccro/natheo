<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Médias et dossiers à réunir dans une archive ZIP
 */

namespace App\Api\V2\Input\Admin\Content;

use App\Api\V2\Resource\Admin\Content\AdminMedia;
use App\Api\V2\Resource\Admin\Content\AdminMediaFolder;
use App\Api\V2\Validator\Admin\Content\ValidMediaInput;

#[ValidMediaInput]
final class CreateMediaArchiveInput
{
    /**
     * Médias par leur IRI (/api/v2/admin/medias/{id})
     * @var AdminMedia[]
     */
    public array $medias = [];

    /**
     * Dossiers par leur IRI (/api/v2/admin/media_folders/{id}), avec tout leur contenu
     * @var AdminMediaFolder[]
     */
    public array $folders = [];
}
