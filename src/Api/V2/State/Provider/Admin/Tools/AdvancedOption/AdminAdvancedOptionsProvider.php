<?php

declare(strict_types=1);
/**
 * Lecture de l'état des options avancées
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\State\Provider\Admin\Tools\AdvancedOption;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Resource\Admin\Tools\AdvancedOption\AdminAdvancedOptions;
use App\Service\Api\Admin\Tools\AdvancedOption\AdvancedOptionRunner;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * @implements ProviderInterface<AdminAdvancedOptions>
 */
final readonly class AdminAdvancedOptionsProvider implements ProviderInterface
{
    public function __construct(
        private AdvancedOptionRunner $runner,
        private KernelInterface $kernel,
        private Connection $connection,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminAdvancedOptions
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws Exception
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminAdvancedOptions
    {
        $options = new AdminAdvancedOptions();
        $options->environment = $this->kernel->getEnvironment();
        $options->debug = $this->kernel->isDebug();
        $options->environmentEditable = $this->runner->isEnvironmentEditable();
        $options->resetDataAllowed = $options->debug && $this->runner->isFixturesLoadable();
        $options->resetDatabaseAllowed = $options->debug && $this->runner->isInstallationReopenable();
        $options->databaseName = (string) $this->connection->getDatabase();
        return $options;
    }
}
