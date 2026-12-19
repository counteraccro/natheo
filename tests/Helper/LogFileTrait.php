<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lecture et suppression du fichier de log du jour d'un canal, pour les tests
 */

namespace App\Tests\Helper;

use App\Service\Api\Admin\System\Log\ApiAdminLogService;
use Symfony\Component\Filesystem\Filesystem;

trait LogFileTrait
{
    /**
     * Lignes du log du jour d'un canal, plus récentes d'abord
     * @param string $channel
     * @return array<int, array<string, mixed>>
     */
    protected function readLog(string $channel): array
    {
        /** @var ApiAdminLogService $logService */
        $logService = static::getContainer()->get(ApiAdminLogService::class);
        $file = $logService->findFile(ApiAdminLogService::encodeId($this->logPath($channel)));
        $this->assertNotNull($file);
        return $logService->getEntries($file, null, null, 1, 10)['items'];
    }

    /**
     * @param string $channel
     * @return void
     */
    protected function removeLog(string $channel): void
    {
        (new Filesystem())->remove(self::$kernel->getLogDir() . '/' . $this->logPath($channel));
    }

    /**
     * Chemin du log du jour d'un canal, relatif au dossier des logs
     * @param string $channel
     * @return string
     */
    private function logPath(string $channel): string
    {
        return 'cms/' . self::$kernel->getEnvironment() . '/' . $channel . '-' . date('Y-m-d') . '.log';
    }
}
