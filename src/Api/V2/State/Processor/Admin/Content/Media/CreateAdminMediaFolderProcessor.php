<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Crée un dossier de la médiathèque, dans le dossier de n'importe quel utilisateur
 */

namespace App\Api\V2\State\Processor\Admin\Content\Media;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\Content\Media\CreateMediaFolderInput;
use App\Api\V2\Resource\Admin\Content\Media\AdminMediaFolder;

/**
 * @extends AbstractAdminMediaFolderProcessor<CreateMediaFolderInput, AdminMediaFolder>
 */
final class CreateAdminMediaFolderProcessor extends AbstractAdminMediaFolderProcessor
{
    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminMediaFolder
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminMediaFolder
    {
        $folder = $this->folderService->create(
            $data->name,
            $data->parent === null ? null : $this->folderService->find($data->parent->id),
            $this->userResolver->getUser(),
        );
        return $this->folderProvider->map($folder);
    }
}
