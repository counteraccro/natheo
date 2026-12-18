<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Écriture de .env.local
 */

namespace App\Tests\Service\Global;

use App\Enum\Installation\KeyEnv;
use App\Service\Global\EnvFile;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\Filesystem\Filesystem;

class EnvFileTest extends TestCase
{
    private string $directory;

    private EnvFile $envFile;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/' . uniqid('natheo_env_', true);
        (new Filesystem())->mkdir($this->directory);
        $this->envFile = new EnvFile($this->directory, 'dev');
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->directory);
    }

    /**
     * Fichier créé, variable remplacée sur place, autres lignes conservées
     * @return void
     */
    public function testWrite(): void
    {
        $this->envFile->write(['APP_ENV' => 'dev']);
        $this->assertSame("APP_ENV=dev\n", $this->read());

        file_put_contents($this->getPath(), "# Poste local\nAPP_ENV=dev\nNATHEO_DEBUG=1");
        $this->envFile->write(['APP_ENV' => 'prod', 'NATHEO_INSTALLED' => '1']);
        $this->assertSame("# Poste local\nAPP_ENV=prod\nNATHEO_DEBUG=1\nNATHEO_INSTALLED=1\n", $this->read());
    }

    /**
     * Valeur relue à l'identique par Dotenv, caractères spéciaux compris
     * @param string $value
     * @return void
     */
    #[DataProvider('valueProvider')]
    public function testValueReadBack(string $value): void
    {
        $this->envFile->write(['DATABASE_URL' => 'ancienne', 'APP_ENV' => 'prod']);
        $this->envFile->write(['DATABASE_URL' => $value]);
        $this->assertSame(['DATABASE_URL' => $value, 'APP_ENV' => 'prod'], (new Dotenv())->parse($this->read()));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function valueProvider(): iterable
    {
        yield 'adresse de base' => ['mysql://root:p%40ss%24@127.0.0.1:3306/natheo?serverVersion=8.4&charset=utf8mb4'];
        yield 'variable, groupe et commentaire' => ['a $APP_ENV $1 \\1 # "b"'];
        yield 'valeur vide' => [''];
    }

    /**
     * Apostrophe ou retour à la ligne refusés, fichier laissé tel quel
     * @param string $value
     * @return void
     */
    #[DataProvider('refusedProvider')]
    public function testWriteRefused(string $value): void
    {
        $this->envFile->write(['APP_ENV' => 'dev']);
        try {
            $this->envFile->write(['APP_ENV' => 'prod', 'DATABASE_URL' => $value]);
            $this->fail('Valeur acceptée');
        } catch (\InvalidArgumentException) {
            $this->assertSame("APP_ENV=dev\n", $this->read());
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function refusedProvider(): iterable
    {
        yield 'apostrophe' => ["a'b"];
        yield 'retour à la ligne' => ["a\nAPP_DEBUG=1"];
    }

    /**
     * @return void
     */
    public function testSwitchAppEnv(): void
    {
        $this->assertSame('prod', $this->envFile->switchAppEnv());
        $this->assertSame("APP_ENV=prod\n", $this->read());
        $this->assertSame('dev', (new EnvFile($this->directory, 'prod'))->switchAppEnv());
        $this->assertSame("APP_ENV=dev\n", $this->read());
    }

    /**
     * .env.local.php lu à la place de .env.local : APP_ENV n'est plus modifiable
     * @return void
     */
    public function testDumped(): void
    {
        $this->assertFalse($this->envFile->isDumped());
        file_put_contents($this->directory . '/' . EnvFile::DUMPED_FILE, '<?php return [];');
        $this->assertTrue($this->envFile->isDumped());
        $this->assertFalse($this->envFile->isAppEnvEditable());
        $this->assertFalse($this->envFile->isInstalledEditable());
    }

    /**
     * @return void
     */
    public function testIsWritable(): void
    {
        $this->assertTrue($this->envFile->isWritable());
        $this->assertFalse((new EnvFile($this->directory . '/absent', 'dev'))->isWritable());
    }

    /**
     * Variable du serveur distinguée de celle chargée par Dotenv
     * @return void
     */
    public function testFindServerVariables(): void
    {
        $initial = $_SERVER;
        try {
            $_SERVER['DATABASE_URL'] = 'mysql://serveur';
            $_SERVER['APP_SECRET'] = 'fichier';
            $_SERVER['SYMFONY_DOTENV_VARS'] = 'APP_SECRET';
            unset($_SERVER['NATHEO_DBNAME']);
            $keys = [KeyEnv::DATABASE_URL, KeyEnv::APP_SECRET, KeyEnv::NATHEO_DBNAME];
            $this->assertSame(['DATABASE_URL'], $this->envFile->findServerVariables($keys));

            unset($_SERVER['NATHEO_INSTALLED']);
            $this->assertTrue($this->envFile->isInstalledEditable());
            $_SERVER['NATHEO_INSTALLED'] = '1';
            $this->assertFalse($this->envFile->isInstalledEditable());
        } finally {
            $_SERVER = $initial;
        }
    }

    private function getPath(): string
    {
        return $this->directory . '/' . EnvFile::FILE;
    }

    private function read(): string
    {
        return (string) file_get_contents($this->getPath());
    }
}
