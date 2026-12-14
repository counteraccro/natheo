<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Provider d'une action du journal
 */

namespace App\Api\V2\State\Provider\Admin\System\ActionLog;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Api\V2\Exception\NotFoundException;
use App\Api\V2\Mapper\Admin\System\ActionLog\AdminActionLogMapper;
use App\Api\V2\Resource\Admin\System\ActionLog\AdminActionLog;
use App\Service\Api\Admin\System\Log\ApiAdminActionLogService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @implements ProviderInterface<AdminActionLog>
 */
final readonly class AdminActionLogProvider implements ProviderInterface
{
    public function __construct(
        private ApiAdminActionLogService $actionLogService,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @param Operation $operation
     * @param array $uriVariables
     * @param array $context
     * @return AdminActionLog
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AdminActionLog
    {
        $row = $this->actionLogService->find((int) ($uriVariables['id'] ?? 0));
        if ($row === null) {
            throw new NotFoundException($this->translator->trans('log.error.action_not_found', domain: 'log'));
        }
        return (new AdminActionLogMapper())->map($row);
    }
}
