<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Modifie un média : traductions, dossier, corbeille ou restauration, avec le droit de modification
 */

namespace App\Api\V2\State\Processor\Admin\Content\Media;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\Content\Media\UpdateMediaInput;
use App\Api\V2\Resource\Admin\Content\Media\AdminMedia;
use App\Enum\Admin\Content\Media\MediaLogAction;
use App\Enum\Admin\System\ActionLog\ActionLogAction;
use App\Security\Voter\ContentVoter;

/**
 * @extends AbstractAdminMediaProcessor<UpdateMediaInput, AdminMedia>
 */
final class UpdateAdminMediaProcessor extends AbstractAdminMediaProcessor
{
    /**
     * Action de l'écriture en cours
     * @var string
     */
    private string $action = ActionLogAction::UPDATE->value;

    /**
     * Les traductions sont écrites avant le déplacement, la corbeille en dernier
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminMedia
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminMedia
    {
        $media = $this->mediaProvider->find($uriVariables);
        $this->denyUnlessGranted(ContentVoter::EDIT, $media);
        $this->action = ActionLogAction::UPDATE->value;

        if ($data->translations !== null) {
            $translations = [];
            foreach ($data->translations as $translation) {
                $translations[$translation->locale] = ['title' => $translation->title, 'alt' => $translation->alt];
            }
            $this->mediaService->updateTranslations($media, $translations);
        }
        if ($data->isFolderSent()) {
            $folderId = $data->getFolder()?->id;
            if ($folderId !== $media->getMediaFolder()?->getId()) {
                $this->mediaService->move(
                    $media,
                    $folderId === null ? null : $this->mediaService->findFolder($folderId),
                );
                $this->action = MediaLogAction::MOVE->value;
            }
        }
        if ($data->trashed !== null && $data->trashed !== $media->isTrashed()) {
            $data->trashed ? $this->mediaService->trash($media) : $this->mediaService->restore($media);
            $this->action = ($data->trashed ? MediaLogAction::TRASH : MediaLogAction::RESTORE)->value;
        }
        return $this->mediaProvider->map($media);
    }

    /**
     * trash, restore ou move quand l'écriture change la corbeille ou le dossier, update sinon
     * @param Operation $operation
     * @param mixed $data
     * @return string
     */
    protected function getLogAction(Operation $operation, mixed $data): string
    {
        return $this->action;
    }
}
