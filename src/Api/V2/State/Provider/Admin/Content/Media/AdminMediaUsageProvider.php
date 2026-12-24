<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider des usages d'un média
 */

namespace App\Api\V2\State\Provider\Admin\Content\Media;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Filter\Admin\IdentifierFilter;
use App\Api\V2\Resource\Admin\Content\Media\AdminMediaUsage;
use App\Service\Api\Admin\Content\Media\ApiAdminMediaService;

/**
 * @implements ProviderInterface<AdminMediaUsage>
 */
final readonly class AdminMediaUsageProvider implements ProviderInterface
{
    public function __construct(private ApiAdminMediaService $mediaService) {}

    /**
     * Liste vide pour un média inconnu
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminMediaUsage[]
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $media = $this->mediaService->find((int) IdentifierFilter::getValue($operation, 'media'));
        if ($media === null) {
            return [];
        }
        return array_map(
            fn(array $usage) => new AdminMediaUsage($usage['type']->getSlug(), $usage['id'], $usage['title']),
            $this->mediaService->findUsages($media),
        );
    }
}
