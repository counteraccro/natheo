<?php

declare(strict_types=1);
/**
 * Lecture des versions et réglages du serveur
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace App\Api\V2\State\Provider\Admin\System\Information;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Output\Admin\System\Information\AdminInformationCommand;
use App\Api\V2\Output\Admin\System\Information\AdminInformationDatabase;
use App\Api\V2\Output\Admin\System\Information\AdminInformationNatheo;
use App\Api\V2\Output\Admin\System\Information\AdminInformationPhp;
use App\Api\V2\Output\Global\WorkerInformation;
use App\Api\V2\Resource\Admin\System\Information\AdminSystemInformation;
use App\Service\Api\Admin\System\Information\ApiAdminInformationService;
use App\Service\Api\Admin\Tools\Database\ApiAdminDatabaseService;
use App\Service\Global\BackgroundTask\VisitTasks;
use App\Service\Global\WorkerStatus;
use Doctrine\DBAL\Exception;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

/**
 * @implements ProviderInterface<AdminSystemInformation>
 */
final readonly class AdminSystemInformationProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminInformationService $informationService,
        private ApiAdminDatabaseService $databaseService,
        private WorkerStatus $workerStatus,
        private VisitTasks $visitTasks,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminSystemInformation
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws Exception
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminSystemInformation
    {
        $database = $this->informationService->getDatabase();

        $information = new AdminSystemInformation();
        $information->natheo = new AdminInformationNatheo(...$this->informationService->getNatheo());
        $information->php = new AdminInformationPhp(...$this->informationService->getPhp());
        $information->webServer = $this->informationService->getWebServer();
        $information->database = new AdminInformationDatabase(
            ...[...$database, ...$this->databaseService->getTotals(), 'platform' => $database['platform']->getSlug()],
        );
        $information->commands = array_map(
            fn(array $command) => new AdminInformationCommand(...$command),
            $this->informationService->getCommands(),
        );
        $worker = $this->workerStatus->get();
        $information->worker = new WorkerInformation(
            $worker['state']->getSlug(),
            $worker['lastSeenAt'],
            $this->visitTasks->isEnabled(),
        );
        return $information;
    }
}
