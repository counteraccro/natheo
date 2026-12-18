<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Site non installé pendant un test, avec ses fichiers dans var/installation_test
 */

namespace App\Tests\Helper\Installation;

use App\Enum\Installation\KeyEnv;
use Symfony\Component\Filesystem\Filesystem;

trait NotInstalledTrait
{
    /**
     * Valeur de SYMFONY_DOTENV_VARS avant le test
     * @var string|null
     */
    private ?string $dotenvVars = null;

    /**
     * À appeler avant le démarrage du kernel
     * @return void
     */
    protected function startNotInstalled(): void
    {
        $this->setInstalled('0');
        // Variables de la CI présentées comme lues dans .env, sinon l'installation les refuse
        $this->dotenvVars = (string) ($_SERVER['SYMFONY_DOTENV_VARS'] ?? '');
        $_SERVER['SYMFONY_DOTENV_VARS'] = implode(',', [$this->dotenvVars, ...array_column(KeyEnv::cases(), 'value')]);
        $this->removeInstallationFiles();
    }

    /**
     * @return void
     */
    protected function stopNotInstalled(): void
    {
        $this->setInstalled('1');
        if ($this->dotenvVars !== null) {
            $_SERVER['SYMFONY_DOTENV_VARS'] = $this->dotenvVars;
            $this->dotenvVars = null;
        }
        $this->removeInstallationFiles();
    }

    /**
     * @return string
     */
    protected function getInstallationDirectory(): string
    {
        return dirname(__DIR__, 3) . '/var/installation_test';
    }

    /**
     * @param string $value
     * @return void
     */
    private function setInstalled(string $value): void
    {
        $_ENV[KeyEnv::NATHEO_INSTALLED->value] = $_SERVER[KeyEnv::NATHEO_INSTALLED->value] = $value;
    }

    /**
     * @return void
     */
    private function removeInstallationFiles(): void
    {
        $filesystem = new Filesystem();
        $filesystem->remove($this->getInstallationDirectory());
        $filesystem->mkdir($this->getInstallationDirectory());
    }
}
