<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fichiers de log de var/log : liste, lecture paginée, chemin de téléchargement et suppression
 */

namespace App\Service\Api\Admin\System\Log;

use App\Enum\Admin\System\Log\LogChannel;
use App\Enum\Admin\System\Log\LogLevel;
use App\Enum\Admin\System\Log\LogLevelGroup;
use App\Service\Api\AppApiService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Filesystem\Exception\IOExceptionInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

/**
 * @phpstan-type LogFile array{id: string, path: string, channel: LogChannel, environment: ?string,
 *     date: ?\DateTimeImmutable, size: int, updatedAt: \DateTimeImmutable}
 * @phpstan-type LogEntry array{line: int, datetime: ?\DateTimeImmutable, level: ?LogLevel, channel: ?string,
 *     message: string, context: ?string, extra: ?string}
 */
class ApiAdminLogService extends AppApiService
{
    /**
     * Extension des fichiers lus
     * @var string
     */
    private const string EXTENSION = '.log';

    /**
     * Nom d'un fichier écrit par Monolog : cms/<env>/<canal>-<date>.log, <env>-<date>.log ou <env>.log
     * @var string
     */
    private const string NAME_PATTERN =
        '#^(?:cms/(?<cmsEnv>[a-z]+)/(?<channel>[a-z]+)-(?<cmsDate>\d{4}-\d{2}-\d{2})|' .
        '(?<env>[a-z]+)(?:-(?<date>\d{4}-\d{2}-\d{2}))?)\.log$#';

    /**
     * Entrée de l'index des lignes retenues : position dans le fichier (64 bits) et numéro de ligne (32 bits)
     * @var string
     */
    private const string INDEX_FORMAT = 'JN';

    /**
     * Lecture d'une entrée de l'index
     * @var string
     */
    private const string INDEX_UNPACK = 'Jstart/Nnumber';

    /**
     * Taille en octets d'une entrée de l'index
     * @var int
     */
    private const int INDEX_SIZE = 12;

    /**
     * Fichiers de log, par date de leur nom décroissante, les fichiers sans date à la fin
     * @param \DateTimeImmutable|null $date date du nom du fichier
     * @param string|null $environment
     * @param LogChannel|null $channel
     * @return array<int, LogFile>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getFiles(
        ?\DateTimeImmutable $date = null,
        ?string $environment = null,
        ?LogChannel $channel = null,
    ): array {
        $root = $this->getRoot();
        if ($root === null) {
            return [];
        }

        $files = [];
        foreach (
            (new Finder())
                ->files()
                ->in($root)
                ->name('*' . self::EXTENSION)
            as $file
        ) {
            $logFile = $this->describe(str_replace(DIRECTORY_SEPARATOR, '/', $file->getRelativePathname()));
            if (
                $logFile === null ||
                ($date !== null && $logFile['date']?->format('Y-m-d') !== $date->format('Y-m-d')) ||
                ($environment !== null && $logFile['environment'] !== $environment) ||
                ($channel !== null && $logFile['channel'] !== $channel)
            ) {
                continue;
            }
            $files[] = $logFile;
        }

        usort(
            $files,
            fn(array $a, array $b) => [$b['date']?->format('Y-m-d') ?? '', $b['updatedAt'], $a['path']] <=> [
                $a['date']?->format('Y-m-d') ?? '',
                $a['updatedAt'],
                $b['path'],
            ],
        );
        return $files;
    }

    /**
     * Fichier désigné par son identifiant, null s'il est invalide, absent ou hors du dossier des logs
     * @param string $id chemin relatif encodé en base64url
     * @return LogFile|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findFile(string $id): ?array
    {
        $path = $this->decodeId($id);
        return $path === null ? null : $this->describe($path);
    }

    /**
     * Nombre de lignes du fichier par groupe de niveaux
     * @param LogFile $file
     * @return array<string, int> slug du groupe => nombre, plus total
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function countLevels(array $file): array
    {
        $counts = array_fill_keys(LogLevelGroup::getSlugs(), 0);
        $total = 0;
        $handle = $this->open($file);
        while (($line = fgets($handle)) !== false) {
            if (trim($line) === '') {
                continue;
            }
            $total++;
            $group = $this->readLevel($line)?->getGroup();
            if ($group !== null) {
                $counts[$group->getSlug()]++;
            }
        }
        fclose($handle);
        return ['total' => $total] + $counts;
    }

    /**
     * Lignes d'un fichier, plus récentes d'abord, filtrées par groupe de niveaux et par texte
     * @param LogFile $file
     * @param LogLevelGroup|null $group
     * @param string|null $search recherche sans casse dans le message et le contexte
     * @param int $page
     * @param int $limit
     * @return array{items: array<int, LogEntry>, total: int}
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getEntries(array $file, ?LogLevelGroup $group, ?string $search, int $page, int $limit): array
    {
        $handle = $this->open($file);
        // Position et numéro de chaque ligne retenue, compactés pour tenir sur un gros fichier
        $index = '';
        $number = 0;
        $offset = ftell($handle);
        while (($line = fgets($handle)) !== false) {
            $start = $offset;
            $offset = ftell($handle);
            if (trim($line) === '') {
                continue;
            }
            $number++;
            if ($group !== null && $this->readLevel($line)?->getGroup() !== $group) {
                continue;
            }
            if ($search !== null && !$this->matches($line, $number, $search)) {
                continue;
            }
            $index .= pack(self::INDEX_FORMAT, $start, $number);
        }

        $total = intdiv(strlen($index), self::INDEX_SIZE);
        $first = $total - 1 - max(0, ($page - 1) * $limit);
        $items = [];
        for ($position = $first; $position >= 0 && $position > $first - $limit; $position--) {
            ['start' => $start, 'number' => $lineNumber] = unpack(
                self::INDEX_UNPACK,
                $index,
                $position * self::INDEX_SIZE,
            );
            fseek($handle, $start);
            $items[] = $this->decode((string) fgets($handle), $lineNumber);
        }
        fclose($handle);
        return ['items' => $items, 'total' => $total];
    }

    /**
     * Chemin absolu du fichier, pour le téléchargement
     * @param LogFile $file
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getAbsolutePath(array $file): string
    {
        return $this->getRoot() . DIRECTORY_SEPARATOR . $file['path'];
    }

    /**
     * Supprime le fichier, false si le système de fichiers refuse
     * @param LogFile $file
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function deleteFile(array $file): bool
    {
        try {
            (new Filesystem())->remove($this->getAbsolutePath($file));
        } catch (IOExceptionInterface) {
            return false;
        }
        return true;
    }

    /**
     * Identifiant d'un fichier : son chemin relatif en base64url, un seul segment d'URL
     * @param string $path
     * @return string
     */
    public static function encodeId(string $path): string
    {
        return rtrim(strtr(base64_encode($path), '+/', '-_'), '=');
    }

    /**
     * Chemin relatif d'un identifiant, null s'il n'est pas du base64url ou contient un octet nul
     * @param string $id
     * @return string|null
     */
    private function decodeId(string $id): ?string
    {
        if ($id === '' || preg_match('/^[A-Za-z0-9_-]+$/', $id) !== 1) {
            return null;
        }
        $path = base64_decode(strtr($id, '-_', '+/'), true);
        return $path === false || str_contains($path, "\0") ? null : $path;
    }

    /**
     * Description d'un fichier à partir de son chemin relatif, null s'il n'existe pas, n'est pas un .log ou sort du
     * dossier des logs
     * @param string $path
     * @return LogFile|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function describe(string $path): ?array
    {
        $root = $this->getRoot();
        if ($root === null || !str_ends_with($path, self::EXTENSION)) {
            return null;
        }
        $real = realpath($root . DIRECTORY_SEPARATOR . $path);
        if ($real === false || !is_file($real) || !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
            return null;
        }

        $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($real, strlen($root) + 1));
        preg_match(self::NAME_PATTERN, $relative, $parts);
        $date = $parts['cmsDate'] ?? '' ?: $parts['date'] ?? '';
        return [
            'id' => self::encodeId($relative),
            'path' => $relative,
            'channel' => LogChannel::tryFrom($parts['channel'] ?? '') ?? LogChannel::APP,
            'environment' => $parts['cmsEnv'] ?? '' ?: $parts['env'] ?? '' ?: null,
            'date' => $date !== '' ? (\DateTimeImmutable::createFromFormat('!Y-m-d', $date) ?: null) : null,
            'size' => (int) filesize($real),
            'updatedAt' => (new \DateTimeImmutable('@' . filemtime($real)))->setTimezone(
                new \DateTimeZone(date_default_timezone_get()),
            ),
        ];
    }

    /**
     * Dossier des logs résolu, null s'il n'existe pas
     * @return string|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getRoot(): ?string
    {
        $root = realpath($this->getKernel()->getLogDir());
        return $root === false ? null : $root;
    }

    /**
     * @param LogFile $file
     * @return resource
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function open(array $file)
    {
        $handle = fopen($this->getAbsolutePath($file), 'r');
        if ($handle === false) {
            throw new \RuntimeException(sprintf('Log file "%s" cannot be read.', $file['path']));
        }
        return $handle;
    }

    /**
     * Niveau d'une ligne JSON de Monolog lu sans la décoder
     * @param string $line
     * @return LogLevel|null
     */
    private function readLevel(string $line): ?LogLevel
    {
        return preg_match('/"level_name":"([A-Z]+)"/', $line, $match) === 1
            ? LogLevel::tryFrom(strtolower($match[1]))
            : null;
    }

    /**
     * Ligne décodée ; une ligne qui n'est pas du JSON de Monolog est rendue telle quelle comme message
     * @param string $line
     * @param int $number
     * @return LogEntry
     */
    private function decode(string $line, int $number): array
    {
        $data = json_decode(trim($line), true);
        if (!is_array($data)) {
            return [
                'line' => $number,
                'datetime' => null,
                'level' => null,
                'channel' => null,
                'message' => trim($line),
                'context' => null,
                'extra' => null,
            ];
        }

        try {
            $datetime = isset($data['datetime']) ? new \DateTimeImmutable((string) $data['datetime']) : null;
        } catch (\Exception) {
            $datetime = null;
        }
        return [
            'line' => $number,
            'datetime' => $datetime,
            'level' => LogLevel::tryFrom(strtolower((string) ($data['level_name'] ?? ''))),
            'channel' => isset($data['channel']) ? (string) $data['channel'] : null,
            'message' => (string) ($data['message'] ?? ''),
            'context' => $this->encodeJson($data['context'] ?? null),
            'extra' => $this->encodeJson($data['extra'] ?? null),
        ];
    }

    /**
     * Données d'une ligne en JSON indenté, null si vides
     * @param mixed $value
     * @return string|null
     */
    private function encodeJson(mixed $value): ?string
    {
        if ($value === null || $value === [] || $value === '') {
            return null;
        }
        return json_encode(
            $value,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE,
        ) ?:
            null;
    }

    /**
     * Vrai si le message, le contexte ou les données ajoutées de la ligne contiennent le texte
     * @param string $line
     * @param int $number
     * @param string $search
     * @return bool
     */
    private function matches(string $line, int $number, string $search): bool
    {
        // Monolog n'échappe que les guillemets et les antislashs : sans eux, la ligne brute écarte vite les autres
        if (!str_contains($search, '"') && !str_contains($search, '\\') && mb_stripos($line, $search) === false) {
            return false;
        }
        $entry = $this->decode($line, $number);
        foreach (['message', 'context', 'extra'] as $field) {
            if ($entry[$field] !== null && mb_stripos($entry[$field], $search) !== false) {
                return true;
            }
        }
        return false;
    }
}
