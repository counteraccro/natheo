<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Processor API v2 : supprime la modification d'une traduction, la valeur livrée est de nouveau servie
 */

namespace App\Api\V2\State\Processor\Admin\System\Translation;

use ApiPlatform\Metadata\Operation;
use App\Api\V2\Resource\Admin\System\Translation\AdminTranslationOverride;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Service\Api\Admin\System\Translation\ApiAdminTranslationService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @extends AbstractAdminProcessor<AdminTranslationOverride, null>
 */
final class DeleteAdminTranslationOverrideProcessor extends AbstractAdminProcessor
{
    public function __construct(private readonly ApiAdminTranslationService $translationService) {}

    /**
     * @param AdminTranslationOverride $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function write(mixed $data, Operation $operation, array $uriVariables, array $context): null
    {
        $this->translationService->deleteOverride($data->domain, $data->locale, $data->key);
        return null;
    }

    /**
     * @param mixed $resource
     * @param array $uriVariables
     * @return string|null
     */
    protected function getLogResourceId(mixed $resource, array $uriVariables): ?string
    {
        return $resource instanceof AdminTranslationOverride
            ? $resource->domain . '.' . $resource->locale . '.' . $resource->key
            : null;
    }
}
