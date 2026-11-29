<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Modifie un dossier de la médiathèque : nom, parent, corbeille ou restauration
 */

namespace App\Api\V2\State\Processor\Admin\Content\Media;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\Content\Media\UpdateMediaFolderInput;
use App\Api\V2\Resource\Admin\Content\Media\AdminMediaFolder;
use App\Enum\Admin\Content\Media\MediaLogAction;
use App\Enum\Admin\System\ActionLog\ActionLogAction;
use App\Security\Voter\ContentVoter;

/**
 * @extends AbstractAdminMediaFolderProcessor<UpdateMediaFolderInput, AdminMediaFolder>
 */
final class UpdateAdminMediaFolderProcessor extends AbstractAdminMediaFolderProcessor
{
    /**
     * Action de l'écriture en cours
     * @var string
     */
    private string $action = ActionLogAction::UPDATE->value;

    /**
     * La restauration passe en premier, la mise à la corbeille en dernier
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminMediaFolder
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminMediaFolder
    {
        $folder = $this->folderProvider->find($uriVariables);
        $this->denyUnlessGranted(ContentVoter::EDIT, $folder);
        $this->action = ActionLogAction::UPDATE->value;

        if ($data->trashed === false && $folder->isTrashed()) {
            $this->denyUnlessGrantedOnSubtree(ContentVoter::EDIT, $folder);
            $this->folderService->restore($folder);
            $this->action = MediaLogAction::RESTORE->value;
        }
        if ($data->name !== null && trim($data->name) !== $folder->getName()) {
            $this->folderService->rename($folder, $data->name);
        }
        if ($data->isParentSent()) {
            $parentId = $data->getParent()?->id;
            if ($parentId !== $folder->getParent()?->getId()) {
                $this->denyUnlessGrantedOnSubtree(ContentVoter::EDIT, $folder);
                $this->folderService->move($folder, $parentId === null ? null : $this->folderService->find($parentId));
                $this->action = MediaLogAction::MOVE->value;
            }
        }
        if ($data->trashed === true && !$folder->isTrashed()) {
            $this->denyUnlessGrantedOnSubtree(ContentVoter::EDIT, $folder);
            $this->folderService->trash($folder);
            $this->action = MediaLogAction::TRASH->value;
        }
        return $this->folderProvider->map($folder);
    }

    /**
     * trash, restore ou move quand l'écriture change la corbeille ou le parent, update sinon
     * @param Operation $operation
     * @param mixed $data
     * @return string
     */
    protected function getLogAction(Operation $operation, mixed $data): string
    {
        return $this->action;
    }
}
