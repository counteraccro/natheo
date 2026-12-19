<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Base des processors des tokens d'API : token lu, nom dans le journal
 */

namespace App\Api\V2\State\Processor\Admin\System\ApiToken;

use App\Api\V2\Resource\Admin\System\ApiToken\AdminApiToken;
use App\Api\V2\State\Processor\Admin\AbstractAdminProcessor;
use App\Api\V2\State\Provider\Admin\System\ApiToken\AdminApiTokenProvider;
use App\Service\Api\Admin\System\ApiToken\ApiAdminApiTokenService;

abstract class AbstractAdminApiTokenProcessor extends AbstractAdminProcessor
{
    public function __construct(
        protected readonly ApiAdminApiTokenService $apiTokenService,
        protected readonly AdminApiTokenProvider $apiTokenProvider,
    ) {}

    /**
     * @param mixed $resource
     * @return string|null
     */
    protected function getLogLabel(mixed $resource): ?string
    {
        return $resource instanceof AdminApiToken ? $resource->name : null;
    }
}
