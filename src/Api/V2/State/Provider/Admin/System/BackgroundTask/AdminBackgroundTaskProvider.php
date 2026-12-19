<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider d'une tâche en arrière-plan
 */

namespace App\Api\V2\State\Provider\Admin\System\BackgroundTask;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Mapper\Admin\System\BackgroundTask\AdminBackgroundTaskMapper;
use App\Api\V2\Resource\Admin\System\BackgroundTask\AdminBackgroundTask;
use App\Service\Api\Admin\System\Log\ApiAdminBackgroundTaskService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminBackgroundTask>
 */
final readonly class AdminBackgroundTaskProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminBackgroundTaskService $backgroundTaskService,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminBackgroundTask
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminBackgroundTask
    {
        $row = $this->backgroundTaskService->find((int) ($uriVariables['id'] ?? 0));
        if ($row === null) {
            throw new NotFoundException($this->translator->trans('log.error.task_not_found', domain: 'log'));
        }
        return (new AdminBackgroundTaskMapper())->map($row, $row['type']->label()->trans($this->translator));
    }
}
