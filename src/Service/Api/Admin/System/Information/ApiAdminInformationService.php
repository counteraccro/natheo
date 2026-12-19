<?php

declare(strict_types=1);
/**
 * Versions et réglages du serveur qui fait tourner le site : Nathéo, PHP, serveur web, base de données et commandes
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Service\Api\Admin\System\Information;

use App\Enum\Admin\System\Information\DatabasePlatform;
use App\Enum\Admin\System\Information\NatheoCommand;
use App\Service\Api\AppApiService;
use Doctrine\DBAL\Exception;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Kernel;

class ApiAdminInformationService extends AppApiService
{
    /**
     * Nathéo et Symfony : versions, environnement et adresse du site
     * @return array{version: string, symfonyVersion: string, environment: string, debug: bool, siteUrl: string}
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getNatheo(): array
    {
        $parameters = $this->getParameterBag();
        $request = $this->getRequestStack()->getMainRequest();
        return [
            'version' => (string) $parameters->get('app.version'),
            'symfonyVersion' => Kernel::VERSION,
            'environment' => (string) $parameters->get('kernel.environment'),
            'debug' => (bool) $parameters->get('kernel.debug'),
            'siteUrl' => $request === null ? '' : $request->getSchemeAndHttpHost() . $request->getBasePath(),
        ];
    }

    /**
     * PHP : version, limites en octets et en secondes (null quand illimitée), extensions chargées
     * @return array{version: string, memoryLimit: ?int, uploadMaxFilesize: ?int, postMaxSize: ?int, uploadLimit: ?int, maxExecutionTime: ?int, extensions: string[]}
     */
    public function getPhp(): array
    {
        $extensions = get_loaded_extensions();
        natcasesort($extensions);
        $maxExecutionTime = (int) ini_get('max_execution_time');
        $uploadLimit = UploadedFile::getMaxFilesize();

        return [
            'version' => PHP_VERSION,
            'memoryLimit' => $this->bytes('memory_limit'),
            'uploadMaxFilesize' => $this->bytes('upload_max_filesize'),
            'postMaxSize' => $this->bytes('post_max_size'),
            'uploadLimit' => $uploadLimit > 0 && $uploadLimit < PHP_INT_MAX ? (int) $uploadLimit : null,
            'maxExecutionTime' => $maxExecutionTime > 0 ? $maxExecutionTime : null,
            'extensions' => array_values($extensions),
        ];
    }

    /**
     * Commandes à lancer sur le serveur, rôle traduit dans la langue de l'interface
     * @return list<array{name: string, description: string, usage: string}>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getCommands(): array
    {
        $translator = $this->getTranslator();
        return array_map(
            fn(NatheoCommand $command) => [
                'name' => $command->value,
                'description' => $command->description()->trans($translator),
                'usage' => $command->usage()->getSlug(),
            ],
            NatheoCommand::cases(),
        );
    }

    /**
     * Logiciel du serveur web, null quand le serveur ne le donne pas
     * @return string|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getWebServer(): ?string
    {
        $software = $this->getRequestStack()->getMainRequest()?->server->get('SERVER_SOFTWARE');
        return is_string($software) && $software !== '' ? $software : null;
    }

    /**
     * Base de données lue sur la connexion Doctrine, sans l'utilisateur ni le mot de passe
     * @return array{platform: DatabasePlatform, serverVersion: string, host: ?string, port: ?int, name: string}
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws Exception
     */
    public function getDatabase(): array
    {
        $connection = $this->getEntityManager()->getConnection();
        $params = $connection->getParams();
        $host = $params['host'] ?? null;
        $port = $params['port'] ?? null;

        return [
            'platform' => DatabasePlatform::fromPlatform($connection->getDatabasePlatform()),
            'serverVersion' => $connection->getServerVersion(),
            'host' => is_string($host) && $host !== '' ? $host : null,
            'port' => is_numeric($port) ? (int) $port : null,
            'name' => (string) $connection->getDatabase(),
        ];
    }

    /**
     * Valeur d'un réglage de taille en octets ; null pour -1 ou 0, qui retirent la limite
     * @param string $option
     * @return int|null
     */
    private function bytes(string $option): ?int
    {
        $value = trim((string) ini_get($option));
        if ($value === '') {
            return null;
        }
        $bytes = ini_parse_quantity($value);
        return $bytes > 0 ? $bytes : null;
    }
}
