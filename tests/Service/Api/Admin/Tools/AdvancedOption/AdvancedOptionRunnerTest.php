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
            (new AdvancedOptionRunner($envFile, $commands, $kernel))->run(AdvancedOptionAction::SWITCH_ENVIRONMENT);
            $this->assertDirectoryDoesNotExist($root . '/prod');
            $this->assertDirectoryExists($root . '/dev');
        } finally {
            $filesystem->remove($root);
        }
    }

    /**
     * La base est supprimée, puis le site renvoyé vers l'installation
     * @return void
     */
    public function testResetDatabase(): void
    {
        $calls = [];
        $commands = $this->createStub(CommandService::class);
        $commands->method('dropDatabase')->willReturnCallback(function () use (&$calls): void {
            $calls[] = 'drop';
        });
        $envFile = $this->createStub(EnvFile::class);
        $envFile->method('write')->willReturnCallback(function (array $values) use (&$calls): void {
            $calls[] = $values;
        });

        $runner = new AdvancedOptionRunner($envFile, $commands, $this->createStub(KernelInterface::class));
        $runner->run(AdvancedOptionAction::RESET_DATABASE);
        $this->assertSame(['drop', ['NATHEO_INSTALLED' => '0']], $calls);
    }

    /**
     * Les données d'origine laissent le site déclaré installé
     * @return void
     */
    public function testResetData(): void
    {
        $envFile = $this->createMock(EnvFile::class);
        $envFile->expects($this->never())->method('write');
        $commands = $this->createMock(CommandService::class);
        foreach (['dropDatabase', 'createDatabase', 'createSchema', 'loadFixtures'] as $method) {
            $commands->expects($this->once())->method($method);
        }
        $kernel = $this->createStub(KernelInterface::class);
        $kernel->method('getEnvironment')->willReturn('dev');
        $runner = new AdvancedOptionRunner($envFile, $commands, $kernel);
        $runner->run(AdvancedOptionAction::RESET_DATA);
    }

    /**
     * En production, la base n'est pas touchée puisque les données ne pourraient pas être rechargées
     * @return void
     */
    public function testResetDataInProduction(): void
    {
        $commands = $this->createMock(CommandService::class);
        $commands->expects($this->never())->method($this->anything());
        $kernel = $this->createStub(KernelInterface::class);
        $kernel->method('getEnvironment')->willReturn('prod');
        $runner = new AdvancedOptionRunner($this->createStub(EnvFile::class), $commands, $kernel);

        $this->assertFalse($runner->isFixturesLoadable());
        $this->expectException(\LogicException::class);
        $runner->run(AdvancedOptionAction::RESET_DATA);
    }
}
