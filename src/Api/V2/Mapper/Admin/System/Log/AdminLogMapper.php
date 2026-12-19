<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Conversion des fichiers et des lignes de log en ressources API v2 d'administration
 */

namespace App\Api\V2\Mapper\Admin\System\Log;

use App\Api\V2\Output\Admin\System\Log\AdminLogLevelCount;
use App\Api\V2\Resource\Admin\System\Log\AdminLogEntry;
use App\Api\V2\Resource\Admin\System\Log\AdminLogFile;
use App\Service\Api\Admin\System\Log\ApiAdminLogService;

/**
 * @phpstan-import-type LogFile from ApiAdminLogService
 * @phpstan-import-type LogEntry from ApiAdminLogService
 */
final class AdminLogMapper
{
    /**
     * Fichier de la liste, sans ses compteurs
     * @param LogFile $file
     * @return AdminLogFile
     */
    public function mapFileSummary(array $file): AdminLogFile
    {
        $resource = new AdminLogFile();
        $resource->id = $file['id'];
        $resource->path = $file['path'];
        $resource->channel = $file['channel']->getSlug();
        $resource->environment = $file['environment'];
        $resource->date = $file['date']?->format('Y-m-d');
        $resource->size = $file['size'];
        $resource->updatedAt = $file['updatedAt']->format(\DateTimeInterface::ATOM);
        return $resource;
    }

    /**
     * Fichier avec son nombre de lignes par groupe de niveaux
     * @param LogFile $file
     * @param array<string, int> $counts résultat de ApiAdminLogService::countLevels()
     * @return AdminLogFile
     */
    public function mapFile(array $file, array $counts): AdminLogFile
    {
        $resource = $this->mapFileSummary($file);
        $resource->lineCount = $counts['total'];
        $resource->levelCounts = new AdminLogLevelCount(
            $counts['error'],
            $counts['warning'],
            $counts['info'],
            $counts['debug'],
        );
        return $resource;
    }

    /**
     * @param string $fileId
     * @param LogEntry $entry
     * @return AdminLogEntry
     */
    public function mapEntry(string $fileId, array $entry): AdminLogEntry
    {
        $resource = new AdminLogEntry();
        $resource->fileId = $fileId;
        $resource->line = $entry['line'];
        $resource->datetime = $entry['datetime']?->format(\DateTimeInterface::RFC3339_EXTENDED);
        $resource->level = $entry['level']?->getSlug();
        $resource->channel = $entry['channel'];
        $resource->message = $entry['message'];
        $resource->context = $entry['context'];
        $resource->extra = $entry['extra'];
        return $resource;
    }
}
