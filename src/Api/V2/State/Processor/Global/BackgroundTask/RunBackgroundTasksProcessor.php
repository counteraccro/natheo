<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Traite POST /background_task_runs
 */

namespace App\Api\V2\State\Processor\Global\BackgroundTask;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Service\Global\BackgroundTask\VisitTasks;

/**
 * @implements ProcessorInterface<mixed, null>
 */
final readonly class RunBackgroundTasksProcessor implements ProcessorInterface
{
    public function __construct(private VisitTasks $visitTasks) {}

    /**
     * @param mixed $data
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return null
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $this->visitTasks->run();
        return null;
    }
}
