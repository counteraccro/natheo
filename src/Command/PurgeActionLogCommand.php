<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Supprime les actions du journal plus anciennes que la durée de l'option action_log_purge_days
 */

namespace App\Command;

use App\Enum\Admin\System\Information\NatheoCommand;
use App\Service\Api\Admin\System\Log\ApiAdminActionLogService;
use App\Service\LoggerService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[
    AsCommand(
        name: NatheoCommand::ACTION_LOG_PURGE->value,
        description: 'Supprime les actions du journal plus anciennes que la durée de conservation',
    ),
]
class PurgeActionLogCommand extends Command
{
    public function __construct(
        private readonly ApiAdminActionLogService $actionLogService,
        private readonly LoggerService $loggerService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $days = $this->actionLogService->getPurgeDays();
        if ($days === 0) {
            $output->writeln('Journal des actions conservé sans limite (action_log_purge_days = 0).');
            return Command::SUCCESS;
        }
        $count = $this->actionLogService->purge();
        $this->loggerService->logActionLogPurge($count, $days);
        $output->writeln(sprintf('%d action(s) de plus de %d jours supprimée(s) du journal.', $count, $days));
        return Command::SUCCESS;
    }
}
