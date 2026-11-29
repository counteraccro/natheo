<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider des totaux de la médiathèque
 */

namespace App\Api\V2\State\Provider\Admin\Content\Media;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Resource\Admin\Content\Media\AdminMediaLibrary;
use App\Service\Api\Admin\Content\Media\ApiAdminMediaService;

/**
 * @implements ProviderInterface<AdminMediaLibrary>
 */
final readonly class AdminMediaLibraryProvider implements ProviderInterface
{
    public function __construct(private ApiAdminMediaService $mediaService) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminMediaLibrary
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminMediaLibrary
    {
        $totals = $this->mediaService->getLibraryTotals();
        return new AdminMediaLibrary($totals['mediaCount'], $totals['size'], $totals['trashCount']);
    }
}
