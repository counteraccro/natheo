<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Remplace la couverture d'une vidéo, avec le droit de modification sur la vidéo
 */

namespace App\Api\V2\State\Processor\Admin\Content\Media;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\Content\Media\CreateMediaPosterInput;
use App\Api\V2\Resource\Admin\Content\Media\AdminMedia;
use App\Enum\Admin\System\ActionLog\ActionLogAction;
use App\Security\Voter\ContentVoter;

/**
 * @extends AbstractAdminMediaProcessor<CreateMediaPosterInput, AdminMedia>
 */
final class CreateAdminMediaPosterProcessor extends AbstractAdminMediaProcessor
{
    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminMedia
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminMedia
    {
        $media = $this->mediaProvider->find(['id' => $data->media->id]);
        $this->denyUnlessGranted(ContentVoter::EDIT, $media);
        $this->mediaService->replaceCover($media, $data->cover);
        return $this->mediaProvider->map($media);
    }

    /**
     * La couverture modifie la vidéo
     * @param Operation $operation
     * @param mixed $data
     * @return string
     */
    protected function getLogAction(Operation $operation, mixed $data): string
    {
        return ActionLogAction::UPDATE->value;
    }
}
