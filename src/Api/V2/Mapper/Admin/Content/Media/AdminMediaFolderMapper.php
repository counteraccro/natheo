<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion d'un dossier de la médiathèque en ressource AdminMediaFolder
 */

namespace App\Api\V2\Mapper\Admin\Content\Media;

use App\Api\V2\Output\Admin\Content\Media\AdminMediaFolderPathItem;
use App\Api\V2\Output\Admin\Global\AdminAuthor;
use App\Api\V2\Output\Admin\Global\Permissions;
use App\Api\V2\Resource\Admin\Content\Media\AdminMediaFolder;
use App\Entity\Admin\Content\Media\MediaFolder;

final readonly class AdminMediaFolderMapper
{
    /**
     * @param MediaFolder $folder
     * @param AdminMediaFolderPathItem[] $folderPath dossiers parents, de la racine au parent
     * @param array{mediaCount: int, size: int, folderCount: int} $stats
     * @param string[] $previewUrls
     * @param AdminAuthor|null $author
     * @param Permissions $permissions
     * @return AdminMediaFolder
     */
    public function map(
        MediaFolder $folder,
        array $folderPath,
        array $stats,
        array $previewUrls,
        ?AdminAuthor $author,
        Permissions $permissions,
    ): AdminMediaFolder {
        $resource = new AdminMediaFolder();
        $resource->id = (int) $folder->getId();
        $resource->name = (string) $folder->getName();
        $resource->folderPath = $folderPath;
        $resource->trashed = $folder->isTrashed();
        $resource->trashedAt = $folder->getTrashedAt()?->format(\DateTimeInterface::ATOM);
        $resource->mediaCount = $stats['mediaCount'];
        $resource->size = $stats['size'];
        $resource->folderCount = $stats['folderCount'];
        $resource->previewUrls = $folder->isTrashed() ? [] : array_values($previewUrls);
        $resource->author = $author;
        $resource->createdAt = $folder->getCreatedAt()?->format(\DateTimeInterface::ATOM);
        $resource->updatedAt = $folder->getUpdateAt()?->format(\DateTimeInterface::ATOM);
        $resource->permissions = $permissions;
        return $resource;
    }
}
