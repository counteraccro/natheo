<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Vérifications du serveur avant l'installation : PHP, extensions, dossiers et fichier de configuration
 */

namespace App\Service\Api\Installation;

use App\Api\V2\Output\Installation\InstallationCheck;
use App\Enum\Installation\DatabaseServer;
use App\Enum\Installation\KeyEnv;
use App\Service\Global\EnvFile;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Exception\IOExceptionInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Contracts\Translation\TranslatorInterface;

class InstallationRequirements
{
    public const string PHP_VERSION = '8.4.1';

    private const array EXTENSIONS = ['gd', 'intl', 'mbstring', 'zip'];

    private const array FOLDERS = ['var', 'public/uploads'];

    private const array MEDIA_FOLDERS = ['public/assets/natheotheque', 'public/assets/thumbnails'];

    private const array ENV_KEYS = [
        KeyEnv::DATABASE_URL,
        KeyEnv::NATHEO_DBNAME,
        KeyEnv::APP_SECRET,
        KeyEnv::NATHEO_INSTALLED,
    ];

    public function __construct(
        private readonly EnvFile $envFile,
        private readonly TranslatorInterface $translator,
        #[Autowire('%kernel.project_dir%')] private readonly string $projectDir,
    ) {}

    /**
     * @return InstallationCheck[]
     */
    public function check(): array
    {
        return [
            $this->checkPhp(),
            $this->checkExtensions(),
            $this->checkDatabaseServers(),
            $this->checkFolders(
                'folders',
                self::FOLDERS,
                $this->translator->trans('installation.check.folders_title', domain: 'installation'),
                $this->translator->trans('installation.check.folders_detail', domain: 'installation'),
            ),
            $this->checkFolders(
                'media',
                self::MEDIA_FOLDERS,
                $this->translator->trans('installation.check.media_title', domain: 'installation'),
                $this->translator->trans('installation.check.media_detail', domain: 'installation'),
            ),
            $this->checkConfiguration(),
        ];
    }

    /**
     * Indique si toutes les vérifications sont bonnes
     * @return bool
     */
    public function areMet(): bool
    {
        return array_all($this->check(), fn(InstallationCheck $check) => $check->valid);
    }

    /**
     * @return InstallationCheck
     */
    private function checkPhp(): InstallationCheck
    {
        $version = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION;
        return new InstallationCheck(
            'php',
            version_compare(PHP_VERSION, self::PHP_VERSION, '>='),
            $this->translator->trans('installation.check.php_title', ['version' => $version], 'installation'),
            $this->translator->trans('installation.check.php_detail', ['version' => self::PHP_VERSION], 'installation'),
        );
    }

    /**
     * @return InstallationCheck
     */
    private function checkExtensions(): InstallationCheck
    {
        $missing = array_filter(self::EXTENSIONS, fn(string $name) => !extension_loaded($name));
        if ($missing === []) {
            return new InstallationCheck(
                'extensions',
                true,
                $this->translator->trans('installation.check.extensions_title', domain: 'installation'),
                implode(', ', self::EXTENSIONS),
            );
        }
        return new InstallationCheck(
            'extensions',
            false,
            $this->translator->trans(
                'installation.check.extensions_missing_title',
                $this->describeList($missing),
                'installation',
            ),
            $this->translator->trans('installation.check.extensions_missing_detail', domain: 'installation'),
        );
    }

    /**
     * @return InstallationCheck
     */
    private function checkDatabaseServers(): InstallationCheck
    {
        $servers = DatabaseServer::available();
        if ($servers === []) {
            return new InstallationCheck(
                'database_servers',
                false,
                $this->translator->trans('installation.check.drivers_missing_title', domain: 'installation'),
                $this->translator->trans('installation.check.drivers_missing_detail', domain: 'installation'),
            );
        }
        $names = array_map(
            fn(DatabaseServer $server) => $server === DatabaseServer::MYSQL ? 'MySQL / MariaDB' : 'PostgreSQL',
            $servers,
        );
        return new InstallationCheck(
            'database_servers',
            true,
            $this->translator->trans('installation.check.drivers_title', domain: 'installation'),
            implode(', ', $names),
        );
    }

    /**
     * Dossiers inscriptibles, créés s'ils manquent
     * @param string $name
     * @param string[] $folders chemins depuis la racine du projet
     * @param string $title titre quand tout est bon
     * @param string $detail
     * @return InstallationCheck
     */
    private function checkFolders(string $name, array $folders, string $title, string $detail): InstallationCheck
    {
        $refused = array_filter($folders, fn(string $folder) => !$this->isWritable($this->projectDir . '/' . $folder));
        if ($refused === []) {
            return new InstallationCheck($name, true, $title, $detail);
        }
        return new InstallationCheck(
            $name,
            false,
            $this->translator->trans(
                'installation.check.read_only_title',
                $this->describeList($refused),
                'installation',
            ),
            $this->translator->trans('installation.check.read_only_detail', domain: 'installation'),
        );
    }

    /**
     * Fichier .env.local que Nathéo peut écrire et qui sera lu
     * @return InstallationCheck
     */
    private function checkConfiguration(): InstallationCheck
    {
        $serverVariables = $this->envFile->findServerVariables(self::ENV_KEYS);
        [$valid, $title, $detail] = match (true) {
            $this->envFile->isDumped() => [
                false,
                $this->translator->trans('installation.check.env_dumped_title', domain: 'installation'),
                $this->translator->trans('installation.check.env_dumped_detail', domain: 'installation'),
            ],
            $serverVariables !== [] => [
                false,
                $this->translator->trans(
                    'installation.check.env_server_title',
                    $this->describeList($serverVariables),
                    'installation',
                ),
                $this->translator->trans('installation.check.env_server_detail', domain: 'installation'),
            ],
            !$this->envFile->isWritable() => [
                false,
                $this->translator->trans('installation.check.env_read_only_title', domain: 'installation'),
                $this->translator->trans('installation.check.env_read_only_detail', domain: 'installation'),
            ],
            default => [
                true,
                $this->translator->trans('installation.check.env_title', domain: 'installation'),
                $this->translator->trans('installation.check.env_detail', domain: 'installation'),
            ],
        };
        return new InstallationCheck('configuration', $valid, $title, $detail);
    }

    /**
     * @param string $path
     * @return bool
     */
    private function isWritable(string $path): bool
    {
        try {
            (new Filesystem())->mkdir($path);
        } catch (IOExceptionInterface) {
            return false;
        }
        return is_writable($path);
    }

    /**
     * Paramètres ICU d'une liste de noms
     * @param string[] $names
     * @return array{count: int, names: string}
     */
    private function describeList(array $names): array
    {
        return ['count' => count($names), 'names' => implode(', ', $names)];
    }
}
