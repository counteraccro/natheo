<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Lit GET /installation/worker
 */

namespace App\Api\V2\State\Provider\Installation;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Output\Global\WorkerInformation;
use App\Service\Api\Installation\InstallationRunner;
use App\Service\Api\Installation\InstallationWorkerToken;
use App\Service\Global\BackgroundTask\VisitTasks;
use App\Service\Global\WorkerStatus;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<WorkerInformation>
 */
final readonly class InstallationWorkerProvider implements ProviderInterface
{
    public function __construct(
        private InstallationWorkerToken $workerToken,
        private WorkerStatus $workerStatus,
        private VisitTasks $visitTasks,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return WorkerInformation
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): WorkerInformation
    {
        /** @var Request $request */
        $request = $context['request'];
        if (!$this->workerToken->accepts($request->headers->get(InstallationRunner::TOKEN_HEADER))) {
            throw new NotFoundException($this->translator->trans('api_errors.not.found', domain: 'api_errors'));
        }
        $status = $this->workerStatus->get();
        return new WorkerInformation(
            $status['state']->getSlug(),
            $status['lastSeenAt'],
            $this->visitTasks->isEnabled(),
        );
    }
}
