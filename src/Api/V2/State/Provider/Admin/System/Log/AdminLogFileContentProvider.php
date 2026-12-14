<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider API v2 : fichier de log envoyé tel quel en pièce jointe
 */

namespace App\Api\V2\State\Provider\Admin\System\Log;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Service\Api\Admin\System\Log\ApiAdminLogService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<BinaryFileResponse>
 */
final readonly class AdminLogFileContentProvider implements ProviderInterface
{
    public function __construct(private ApiAdminLogService $logService, private TranslatorInterface $translator) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return BinaryFileResponse
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): BinaryFileResponse
    {
        $file = $this->logService->findFile((string) ($uriVariables['id'] ?? ''));
        if ($file === null) {
            throw new NotFoundException($this->translator->trans('log.error.file_not_found', domain: 'log'));
        }

        $response = new BinaryFileResponse($this->logService->getAbsolutePath($file));
        $response->headers->set('Content-Type', 'text/plain; charset=UTF-8');
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, basename($file['path']));
        return $response;
    }
}
