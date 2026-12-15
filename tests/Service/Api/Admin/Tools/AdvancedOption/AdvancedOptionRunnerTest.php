<?php

declare(strict_types=1);
/**
 * Tests des actions des options avancées
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Tests\Service\Api\Admin\Tools\AdvancedOption;

use App\Enum\Admin\Tools\AdvancedOption\AdvancedOptionAction;
use App\Service\Admin\CommandService;
use App\Service\Api\Admin\Tools\AdvancedOption\AdvancedOptionRunner;
use App\Service\Global\EnvFile;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\KernelInterface;

class AdvancedOptionRunnerTest extends TestCase
{
    /**
     * Le changement d'environnement supprime le cache de l'environnement visé, sans commande ni cache:clear
     * @return void
     */
    public function testSwitchEnvironment(): void
    {
        $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'natheo-runner-' . bin2hex(random_bytes(4));
        $filesystem = new Filesystem();
        $filesystem->mkdir([$root . '/dev', $root . '/prod']);

        $envFile = $this->createMock(EnvFile::class);
        $envFile->expects($this->once())->method('switchAppEnv')->willReturn('prod');
        $commands = $this->createMock(CommandService::class);
        $commands->expects($this->never())->method($this->anything());
        $kernel = $this->createStub(KernelInterface::class);
        $kernel->method('getCacheDir')->willReturn($root . '/dev');

        try {
            new AdvancedOptionRunner($envFile, $commands, $kernel)->run(AdvancedOptionAction::SWITCH_ENVIRONMENT);
            $this->assertDirectoryDoesNotExist($root . '/prod');
            $this->assertDirectoryExists($root . '/dev');
        } finally {
            $filesystem->remove($root);
        }
    }
}
