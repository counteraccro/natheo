<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Supprime les tâches de l'historique plus anciennes que la durée de l'option background_task_purge_days
 */

namespace App\Command;

use App\Enum\Admin\System\Information\NatheoCommand;
use App\Service\Global\BackgroundTask\MaintenancePurges;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[
    AsCommand(
        name: NatheoCommand::BACKGROUND_TASK_PURGE->value,
        description: 'Supprime les tâches en arrière-plan plus anciennes que la durée de conservation',
    ),
]
class PurgeBackgroundTaskCommand extends Command
{
    public function __construct(
        private readonly MaintenancePurges $purges,
        private readonly TranslatorInterface $translator,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $result = $this->purges->purgeBackgroundTasks();
        if ($result->days === 0) {
            $output->writeln($this->translator->trans('command.background_task_purge.unlimited', domain: 'command'));
            return Command::SUCCESS;
        }
        $output->writeln(
            $this->translator->trans(
                'command.background_task_purge.success',
                ['count' => $result->count, 'days' => $result->days],
                'command',
            ),
        );
        return Command::SUCCESS;
    }
}
