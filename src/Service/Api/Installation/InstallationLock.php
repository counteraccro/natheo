<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fichier de l'installation en cours : empreinte du jeton, base choisie et étapes terminées
 */

namespace App\Service\Api\Installation;

use App\Enum\Installation\InstallationStep;
use App\Service\Global\Token\TokenGenerator;
use App\Service\Global\Token\TokenHasher;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

readonly class InstallationLock
{
    public function __construct(#[Autowire('%app.installation.lock_file%')] private string $path) {}

    /**
     * Indique si une installation est en cours
     * @return bool
     */
    public function exists(): bool
    {
        return is_file($this->path);
    }

    /**
     * Crée le fichier, une seule requête y arrive
     * @return string|null jeton en clair, null si une installation est déjà en cours
     */
    public function create(): ?string
    {
        (new Filesystem())->mkdir(dirname($this->path));
        $file = @fopen($this->path, 'x');
        if ($file === false) {
            return null;
        }
        $token = TokenGenerator::generate();
        fwrite($file, json_encode(['token' => TokenHasher::hash($token), 'database' => '', 'done' => []]));
        fclose($file);
        return $token;
    }

    /**
     * Indique si le jeton est celui de l'installation en cours
     * @param string|null $token
     * @return bool
     */
    public function accepts(?string $token): bool
    {
        $hash = $this->read()['token'];
        return $token !== null && $hash !== '' && hash_equals($hash, TokenHasher::hash($token));
    }

    /**
     * Indique si la base est celle de l'installation en cours
     * @param string $database identifiant de la base
     * @return bool
     */
    public function usesDatabase(string $database): bool
    {
        return $this->read()['database'] === $database;
    }

    /**
     * Enregistre la base et termine la configuration ; une autre base ou une base vide annule les étapes déjà faites
     * @param string $database identifiant de la base
     * @param bool $empty vrai pour une base sans table
     * @return void
     */
    public function configure(string $database, bool $empty): void
    {
        $content = $this->read();
        $done = !$empty && $content['database'] === $database ? $content['done'] : [];
        $this->write([...$content, 'database' => $database, 'done' => $done]);
        $this->complete(InstallationStep::CONFIGURATION);
    }

    /**
     * @param InstallationStep $step
     * @return void
     */
    public function complete(InstallationStep $step): void
    {
        $content = $this->read();
        $content['done'] = array_values(array_unique([...$content['done'], $step->getSlug()]));
        $this->write($content);
    }

    /**
     * @param InstallationStep $step
     * @return bool
     */
    public function isDone(InstallationStep $step): bool
    {
        return in_array($step->getSlug(), $this->read()['done'], true);
    }

    /**
     * Exécute une étape si aucune autre n'est en cours
     * @param callable(): void $run
     * @return bool faux si une étape est déjà en cours
     */
    public function exclusively(callable $run): bool
    {
        $file = fopen($this->path . '.running', 'c');
        if ($file === false || !flock($file, LOCK_EX | LOCK_NB)) {
            return false;
        }
        try {
            $run();
            return true;
        } finally {
            flock($file, LOCK_UN);
            fclose($file);
        }
    }

    /**
     * Termine l'installation
     * @return void
     */
    public function delete(): void
    {
        (new Filesystem())->remove([$this->path, $this->path . '.running']);
    }

    /**
     * @return array{token: string, database: string, done: string[]}
     */
    private function read(): array
    {
        $content = $this->exists() ? json_decode((string) file_get_contents($this->path), true) : null;
        return [
            'token' => (string) ($content['token'] ?? ''),
            'database' => (string) ($content['database'] ?? ''),
            'done' => (array) ($content['done'] ?? []),
        ];
    }

    /**
     * @param array{token: string, database: string, done: string[]} $content
     * @return void
     */
    private function write(array $content): void
    {
        (new Filesystem())->dumpFile($this->path, (string) json_encode($content));
    }
}
