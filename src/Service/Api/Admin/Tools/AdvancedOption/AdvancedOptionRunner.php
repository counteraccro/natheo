<?php

declare(strict_types=1);
/**
 * Actions des options avancées sur le fichier .env et la base
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Service\Api\Admin\Tools\AdvancedOption;

use App\Enum\Admin\Tools\AdvancedOption\AdvancedOptionAction;
use App\Enum\Installation\KeyEnv;
use App\EventListener\FixturesLoadGuardListener;
use App\Service\Admin\CommandService;
use App\Service\Global\EnvFile;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\KernelInterface;

class AdvancedOptionRunner
{
    public function __construct(
        private readonly EnvFile $envFile,
        private readonly CommandService $commandService,
        private readonly KernelInterface $kernel,
    ) {}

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
     * Vrai si le site peut être renvoyé vers l'installation
     * @return bool
     */
    public function isInstallationReopenable(): bool
    {
        return $this->envFile->isInstalledEditable();
    }

    /**
     * Vrai si les données d'origine peuvent être rechargées dans l'environnement courant
     * @return bool
     */
    public function isFixturesLoadable(): bool
    {
        return FixturesLoadGuardListener::isAllowedIn($this->kernel->getEnvironment());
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
            AdvancedOptionAction::RESET_DATABASE => $this->resetDatabase(),
        };
    }

    /**
     * Réécrit APP_ENV et supprime le cache de l'environnement visé, reconstruit à la requête suivante. Un cache:clear
     * relancerait le noyau de la requête en cours
     * @return void
     * @throws \Throwable
     */
    private function switchEnvironment(): void
    {
        $target = $this->envFile->switchAppEnv();
        (new Filesystem())->remove(dirname($this->kernel->getCacheDir()) . DIRECTORY_SEPARATOR . $target);
    }

    /**
     * Base recréée avec les données de démonstration, jamais supprimée si elles ne peuvent pas être chargées
     * @return void
     * @throws \Throwable
     */
    private function resetData(): void
    {
        if (!$this->isFixturesLoadable()) {
            throw new \LogicException('Données de démonstration refusées dans cet environnement');
        }
        $this->commandService->dropDatabase();
        $this->commandService->createDatabase();
        $this->commandService->createSchema();
        $this->commandService->loadFixtures();
    }

    /**
     * Base supprimée et installation rouverte. La base part en premier : tant qu'elle a un fondateur, l'installation
     * est refusée
     * @return void
     * @throws \Throwable
     */
    private function resetDatabase(): void
    {
        $this->commandService->dropDatabase();
        $this->envFile->write([KeyEnv::NATHEO_INSTALLED->value => '0']);
    }
}
