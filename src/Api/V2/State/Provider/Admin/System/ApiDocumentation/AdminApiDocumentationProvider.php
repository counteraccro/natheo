<?php

declare(strict_types=1);
/**
 * Lecture de la spécification OpenAPI complète
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\State\Provider\Admin\System\ApiDocumentation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Documentation\AdminOperationsOpenApiFactory;
use App\Api\V2\Resource\Admin\System\ApiDocumentation\AdminApiDocumentation;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * @implements ProviderInterface<AdminApiDocumentation>
 */
final readonly class AdminApiDocumentationProvider implements ProviderInterface
{
    public function __construct(
        private OpenApiFactoryInterface $openApiFactory,
        private NormalizerInterface $normalizer,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminApiDocumentation
     * @throws ExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminApiDocumentation
    {
        $openApi = ($this->openApiFactory)([AdminOperationsOpenApiFactory::WITH_ADMIN => true]);

        $documentation = new AdminApiDocumentation();
        $documentation->spec = $this->normalizer->normalize($openApi, 'json');
        return $documentation;
    }
}
