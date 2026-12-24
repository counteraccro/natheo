<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fichier des passages faits pendant les visites : verrou, date du dernier passage, message en cours, dernières purges
 */

namespace App\Service\Global\BackgroundTask;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

class VisitTasksState
{
    /**
     * @var resource|null
     */
    private $handle = null;

    public function __construct(#[Autowire('%app.visit_tasks.state_file%')] private readonly string $path) {}

    /**
     * Prend le verrou sans attendre ; le système le libère si le processus est tué
     * @return bool faux s'il est déjà pris ou si le fichier ne peut pas être écrit
     */
    public function acquire(): bool
    {
        if ($this->handle !== null) {
            return false;
        }
        if (!is_dir(dirname($this->path))) {
            (new Filesystem())->mkdir(dirname($this->path));
        }
        $handle = @fopen($this->path, 'c+');
        if ($handle === false) {
            return false;
        }
        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);
            return false;
        }
        $this->handle = $handle;
        return true;
    }

    /**
     * @return void
     */
    public function release(): void
    {
        if ($this->handle !== null) {
            flock($this->handle, LOCK_UN);
            fclose($this->handle);
            $this->handle = null;
        }
    }

    /**
     * @return array{ranAt: int, messageId: string|null, purgedAt: int}
     */
    public function read(): array
    {
        // Windows refuse un second accès au fichier pendant le verrou
        $content =
            $this->handle === null ? @file_get_contents($this->path) : stream_get_contents($this->handle, offset: 0);
        $data = json_decode((string) $content, true);
        return [
            'ranAt' => (int) ($data['ranAt'] ?? 0),
            'messageId' => isset($data['messageId']) ? (string) $data['messageId'] : null,
            'purgedAt' => (int) ($data['purgedAt'] ?? 0),
        ];
    }

    /**
     * Modifie les valeurs données, verrou pris
     * @param array{ranAt?: int, messageId?: string|null, purgedAt?: int} $values
     * @return void
     */
    public function update(array $values): void
    {
        if ($this->handle === null) {
            throw new \LogicException('Verrou non pris');
        }
        $content = (string) json_encode([...$this->read(), ...$values]);
        ftruncate($this->handle, 0);
        rewind($this->handle);
        fwrite($this->handle, $content);
        fflush($this->handle);
    }
}
