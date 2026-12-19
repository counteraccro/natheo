<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Envoi d'un média : fichier rangé, média créé dans son dossier, 409 pour un fichier déjà présent
 */

namespace App\Api\V2\State\Processor\Admin\Content\Media;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Input\Admin\Content\Media\CreateMediaInput;
use App\Api\V2\Resource\Admin\Content\Media\AdminMedia;
use App\Api\V2\Security\CurrentUserResolver;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * @extends AbstractAdminMediaProcessor<CreateMediaInput, AdminMedia>
 */
final class CreateAdminMediaProcessor extends AbstractAdminMediaProcessor
{
    private CurrentUserResolver $userResolver;

    /**
     * @param CurrentUserResolver $userResolver
     * @return void
     */
    #[Required]
    public function setUserResolver(CurrentUserResolver $userResolver): void
    {
        $this->userResolver = $userResolver;
    }

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminMedia
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): AdminMedia
    {
        $media = $this->mediaService->create(
            $data->file,
            $data->folder === null ? null : $this->mediaService->findFolder($data->folder->id),
            $this->userResolver->getUser(),
            $data->title,
            $data->isDuplicateAllowed(),
            [
                'width' => CreateMediaInput::toInt($data->width),
                'height' => CreateMediaInput::toInt($data->height),
                'duration' => CreateMediaInput::toInt($data->duration),
            ],
            $data->cover,
        );
        return $this->mediaProvider->map($media);
    }
}
