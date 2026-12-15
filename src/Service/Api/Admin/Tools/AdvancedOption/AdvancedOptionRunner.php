<?php

declare(strict_types=1);
/**
 * Actions des options avancées sur le fichier .env et la base
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Service\Api\Admin\Tools\AdvancedOption;

use App\Enum\Admin\Tools\AdvancedOption\AdvancedOptionAction;
use App\Service\Admin\CommandService;
use App\Service\Global\EnvFile;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class AdvancedOptionRunner
{
    public function __construct(private readonly EnvFile $envFile, private readonly CommandService $commandService) {}

    /**
     * Vrai si APP_ENV peut être changé depuis le back-office
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function isEnvironmentEditable(): bool
    {
        return $this->envFile->isAppEnvEditable();
    }

    /**
     * Lance l'action, sans contrôle de ce qu'elle permet
     * @param AdvancedOptionAction $action
     * @return void
     * @throws \Throwable
     */
    public function run(AdvancedOptionAction $action): void
    {
        match ($action) {
            AdvancedOptionAction::SWITCH_ENVIRONMENT => $this->switchEnvironment(),
            AdvancedOptionAction::RESET_DATA => $this->resetData(),
            AdvancedOptionAction::RESET_DATABASE => $this->commandService->dropDatabase(),
        };
    }

    /**
     * @return void
     * @throws \Throwable
     */
    private function switchEnvironment(): void
    {
        $this->envFile->switchAppEnv();
        $this->commandService->reloadCache();
    }

    /**
     * Base recréée avec les données de démonstration
     * @return void
     * @throws \Throwable
     */
    private function resetData(): void
    {
        $this->commandService->dropDatabase();
        $this->commandService->createDatabase();
        $this->commandService->createSchema();
        $this->commandService->loadFixtures();
    }
}
