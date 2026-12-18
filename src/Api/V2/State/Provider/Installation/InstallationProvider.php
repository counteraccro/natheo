<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lit GET /installation
 */

namespace App\Api\V2\State\Provider\Installation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Output\Installation\InstallationCheck;
use App\Api\V2\Resource\Installation\Installation;
use App\Enum\Installation\DatabaseServer;
use App\Service\Api\Installation\InstallationRequirements;
use App\Service\Api\Installation\InstallationRunner;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * @implements ProviderInterface<Installation>
 */
final readonly class InstallationProvider implements ProviderInterface
{
    public function __construct(private InstallationRunner $runner, private InstallationRequirements $requirements) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return Installation
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): Installation
    {
        /** @var Request $request */
        $request = $context['request'];

        $installation = new Installation();
        $installation->state = $this->runner->getState()->getSlug();
        $installation->checks = $this->requirements->check();
        $installation->ready = array_all($installation->checks, fn(InstallationCheck $check) => $check->valid);
        $installation->databaseServers = array_map(
            fn(DatabaseServer $server) => $server->getSlug(),
            DatabaseServer::available(),
        );
        $installation->siteAddress = $request->getSchemeAndHttpHost() . $request->getBasePath();
        return $installation;
    }
}
