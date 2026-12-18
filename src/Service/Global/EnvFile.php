<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Écriture du fichier .env.local, le fichier .env livré avec Nathéo n'est jamais modifié
 */

namespace App\Service\Global;

use App\Enum\Installation\Env;
use App\Enum\Installation\KeyEnv;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

class EnvFile
{
    public const string FILE = '.env.local';

    /**
     * Fichier généré par composer dump-env, lu à la place des fichiers .env
     * @var string
     */
    public const string DUMPED_FILE = '.env.local.php';

    /**
     * @param string $directory dossier du fichier .env.local
     * @param string $environment
     */
    public function __construct(
        #[Autowire('%app.env_directory%')] private readonly string $directory,
        #[Autowire('%kernel.environment%')] private readonly string $environment,
    ) {}

    /**
     * Remplace les variables données et ajoute les absentes en fin de fichier, créé s'il manque
     * @param array<string, string> $values valeurs par nom de variable, sans apostrophe ni retour à la ligne
     * @return void
     * @throws \InvalidArgumentException si une valeur ne peut pas être écrite
     */
    public function write(array $values): void
    {
        $filesystem = new Filesystem();
        $path = $this->getPath();
        $content = $filesystem->exists($path) ? $filesystem->readFile($path) : '';

        foreach ($values as $key => $value) {
            if (preg_match('/[\'\r\n]/', $value) === 1) {
                throw new \InvalidArgumentException(sprintf('Valeur impossible à écrire pour « %s »', $key));
            }
            $line = $key . '=' . (preg_match('/^\w*$/', $value) === 1 ? $value : "'" . $value . "'");
            $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';
            $content =
                preg_match($pattern, $content) === 1
                    ? preg_replace_callback($pattern, fn() => $line, $content)
                    : ($content === '' ? '' : rtrim($content, "\r\n") . "\n") . $line . "\n";
        }
        $filesystem->dumpFile($path, $content);
    }

    /**
     * Passe APP_ENV de dev à prod, ou de prod à dev
     * @return string nouvel environnement
     */
    public function switchAppEnv(): string
    {
        $target = $this->environment === Env::DEV->value ? Env::PROD->value : Env::DEV->value;
        $this->write([KeyEnv::APP_ENV->value => $target]);
        return $target;
    }

    /**
     * Indique si APP_ENV peut être modifié dans .env.local
     * @return bool
     */
    public function isAppEnvEditable(): bool
    {
        return !$this->isDumped() && $this->findServerVariables([KeyEnv::APP_ENV]) === [];
    }

    /**
     * Indique si NATHEO_INSTALLED peut être modifié dans .env.local
     * @return bool
     */
    public function isInstalledEditable(): bool
    {
        return !$this->isDumped() &&
            $this->isWritable() &&
            $this->findServerVariables([KeyEnv::NATHEO_INSTALLED]) === [];
    }

    /**
     * Indique si .env.local.php est présent
     * @return bool
     */
    public function isDumped(): bool
    {
        return is_file($this->directory . DIRECTORY_SEPARATOR . self::DUMPED_FILE);
    }

    /**
     * Indique si .env.local peut être créé ou remplacé
     * @return bool
     */
    public function isWritable(): bool
    {
        $path = $this->getPath();
        return is_writable($this->directory) && (!is_file($path) || is_writable($path));
    }

    /**
     * Variables définies par le serveur, qui passent avant celles des fichiers .env
     * @param KeyEnv[] $keys variables cherchées
     * @return string[]
     */
    public function findServerVariables(array $keys): array
    {
        // Dotenv liste dans SYMFONY_DOTENV_VARS les variables qu'il a lui-même chargées
        $loaded = explode(',', (string) ($_SERVER['SYMFONY_DOTENV_VARS'] ?? ''));
        $names = array_column($keys, 'value');
        return array_values(
            array_filter($names, fn(string $name) => isset($_SERVER[$name]) && !in_array($name, $loaded, true)),
        );
    }

    /**
     * @return string
     */
    private function getPath(): string
    {
        return $this->directory . DIRECTORY_SEPARATOR . self::FILE;
    }
}
