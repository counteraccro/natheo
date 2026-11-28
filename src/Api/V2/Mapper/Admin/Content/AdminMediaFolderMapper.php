<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion d'un dossier de la médiathèque en ressource AdminMediaFolder
 */

namespace App\Api\V2\Mapper\Admin\Content;

use App\Api\V2\Output\Admin\Content\AdminMediaFolderPathItem;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\Content\AdminMediaFolder;
use App\Entity\Admin\Content\Media\MediaFolder;

final readonly class AdminMediaFolderMapper
{
    /**
     * @param MediaFolder $folder
     * @param AdminMediaFolderPathItem[] $folderPath dossiers parents, de la racine au parent
     * @param Permissions $permissions
     * @return AdminMediaFolder
     */
    public function map(MediaFolder $folder, array $folderPath, Permissions $permissions): AdminMediaFolder
    {
        $user = $folder->getUser();
        $resource = new AdminMediaFolder();
        $resource->id = (int) $folder->getId();
        $resource->name = (string) $folder->getName();
        $resource->folderPath = $folderPath;
        $resource->trashed = $folder->isTrashed();
        $resource->author = $user === null ? null : new AdminAuthor((int) $user->getId(), (string) $user->getLogin());
        $resource->createdAt = $folder->getCreatedAt()?->format(\DateTimeInterface::ATOM);
        $resource->updatedAt = $folder->getUpdateAt()?->format(\DateTimeInterface::ATOM);
        $resource->permissions = $permissions;
        return $resource;
    }
}
