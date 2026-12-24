<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Supprime les notifications lues depuis plus de jours que l'option notification_purge_days, pour tous les utilisateurs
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
        name: NatheoCommand::NOTIFICATION_PURGE->value,
        description: 'Supprime les notifications lues plus anciennes que la durée de l\'option de purge',
    ),
]
class PurgeNotificationCommand extends Command
{
    public function __construct(
        private readonly MaintenancePurges $purges,
        private readonly TranslatorInterface $translator,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $result = $this->purges->purgeNotifications();
        if ($result->days === 0) {
            $output->writeln($this->translator->trans('command.notification_purge.stopped', domain: 'command'));
            return Command::SUCCESS;
        }
        $output->writeln(
            $this->translator->trans(
                'command.notification_purge.success',
                ['count' => $result->count, 'days' => $result->days],
                'command',
            ),
        );
        return Command::SUCCESS;
    }
}
