<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Vérifications du serveur avant l'installation
 */

namespace App\Tests\Service\Api\Installation;

use App\Api\V2\Output\Installation\InstallationCheck;
use App\Service\Api\Installation\InstallationRequirements;
use App\Service\Global\EnvFile;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Translation\IdentityTranslator;

class InstallationRequirementsTest extends TestCase
{
    private string $projectDir;

    private array $server;

    protected function setUp(): void
    {
        $this->server = $_SERVER;
        unset($_SERVER['DATABASE_URL'], $_SERVER['NATHEO_DBNAME'], $_SERVER['APP_SECRET']);
        unset($_SERVER['NATHEO_INSTALLED'], $_SERVER['SYMFONY_DOTENV_VARS']);
        $this->projectDir = sys_get_temp_dir() . '/' . uniqid('natheo_requirements_', true);
        (new Filesystem())->mkdir($this->projectDir);
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        (new Filesystem())->chmod($this->projectDir, 0755, recursive: true);
        (new Filesystem())->remove($this->projectDir);
    }

    /**
     * Version minimale de PHP et extensions identiques à celles de composer.json
     * @return void
     */
    public function testComposerRequirements(): void
    {
        $composer = json_decode((string) file_get_contents(dirname(__DIR__, 4) . '/composer.json'), true);
        $this->assertSame('>=' . InstallationRequirements::PHP_VERSION, $composer['require']['php']);

        $checked = (new \ReflectionClassConstant(InstallationRequirements::class, 'EXTENSIONS'))->getValue();
        $required = array_map(
            fn(string $name) => substr($name, 4),
            array_filter(array_keys($composer['require']), fn(string $name) => str_starts_with($name, 'ext-')),
        );
        // Présentes dans toute installation de PHP, ou vérifiées avec les serveurs de base de données
        $builtIn = ['ctype', 'iconv', 'pdo', 'json', 'dom', 'fileinfo', 'simplexml', 'libxml', 'tokenizer'];
        $this->assertSame([], array_values(array_diff($required, $checked, $builtIn)));
    }

    /**
     * Dossiers créés s'ils manquent, dossier en lecture seule signalé sur sa ligne
     * @return void
     */
    public function testFolders(): void
    {
        $this->assertTrue($this->check('folders')->valid);
        $this->assertTrue($this->check('media')->valid);
        $this->assertDirectoryExists($this->projectDir . '/public/assets/natheotheque');
        $this->assertTrue($this->createRequirements()->areMet());

        chmod($this->projectDir . '/public/assets/natheotheque', 0555);
        $this->assertTrue($this->check('folders')->valid);
        $this->assertFalse($this->check('media')->valid);
        $this->assertFalse($this->createRequirements()->areMet());
    }

    /**
     * Configuration refusée avec .env.local.php, une variable du serveur ou un fichier en lecture seule
     * @return void
     */
    public function testConfiguration(): void
    {
        $this->assertTrue($this->check('configuration')->valid);

        $_SERVER['DATABASE_URL'] = 'mysql://serveur';
        $this->assertSame('installation.check.env_server_title', $this->check('configuration')->title);
        unset($_SERVER['DATABASE_URL']);

        touch($this->projectDir . '/' . EnvFile::FILE);
        chmod($this->projectDir . '/' . EnvFile::FILE, 0444);
        $this->assertSame('installation.check.env_read_only_title', $this->check('configuration')->title);

        touch($this->projectDir . '/' . EnvFile::DUMPED_FILE);
        $check = $this->check('configuration');
        $this->assertFalse($check->valid);
        $this->assertSame('installation.check.env_dumped_title', $check->title);
    }

    /**
     * @param string $name
     * @return InstallationCheck
     */
    private function check(string $name): InstallationCheck
    {
        return array_column($this->createRequirements()->check(), null, 'name')[$name];
    }

    /**
     * @return InstallationRequirements
     */
    private function createRequirements(): InstallationRequirements
    {
        return new InstallationRequirements(
            new EnvFile($this->projectDir, 'prod'),
            new IdentityTranslator(),
            $this->projectDir,
        );
    }
}
