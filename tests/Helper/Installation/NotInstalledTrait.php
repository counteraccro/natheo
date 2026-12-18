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
     * À appeler avant le démarrage du kernel
     * @return void
     */
    protected function startNotInstalled(): void
    {
        $this->setInstalled('0');
        $this->removeInstallationFiles();
    }

    /**
     * @return void
     */
    protected function stopNotInstalled(): void
    {
        $this->setInstalled('1');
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
