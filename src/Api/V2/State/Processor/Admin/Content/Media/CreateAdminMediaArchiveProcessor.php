<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Archive ZIP des médias et dossiers demandés, envoyée en téléchargement puis effacée
 */

namespace App\Api\V2\State\Processor\Admin\Content\Media;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Api\V2\Input\Admin\Content\Media\CreateMediaArchiveInput;
use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\Content\Media\MediaFolder;
use App\Service\Api\Admin\Content\Media\ApiAdminMediaService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

/**
 * Lecture seule : ni If-Match ni journal
 * @implements ProcessorInterface<CreateMediaArchiveInput, BinaryFileResponse>
 */
final readonly class CreateAdminMediaArchiveProcessor implements ProcessorInterface
{
    public function __construct(private ApiAdminMediaService $mediaService) {}

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return BinaryFileResponse
     */
    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): BinaryFileResponse {
        /** @var Media[] $medias */
        $medias = array_filter(array_map(fn($media) => $this->mediaService->find($media->id), $data->medias));
        /** @var MediaFolder[] $folders */
        $folders = array_filter(array_map(fn($folder) => $this->mediaService->findFolder($folder->id), $data->folders));
        $response = new BinaryFileResponse($this->mediaService->buildArchive($medias, $folders));
        $response->headers->set('Content-Type', 'application/zip');
        $response->setContentDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            'mediatheque-' . (new \DateTimeImmutable())->format('Y-m-d') . '.zip',
        );
        return $response->deleteFileAfterSend();
    }
}
