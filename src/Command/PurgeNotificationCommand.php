<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Supprime les notifications lues depuis plus de jours que l'option notification_purge_days, pour tous les utilisateurs
 */

namespace App\Command;

use App\Enum\Admin\System\Information\NatheoCommand;
use App\Service\Api\Admin\Global\Notification\ApiAdminNotificationService;
use App\Service\LoggerService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[
    AsCommand(
        name: NatheoCommand::NOTIFICATION_PURGE->value,
        description: 'Supprime les notifications lues plus anciennes que la durée de l\'option de purge',
    ),
]
class PurgeNotificationCommand extends Command
{
    public function __construct(
        private readonly ApiAdminNotificationService $notificationService,
        private readonly LoggerService $loggerService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $days = $this->notificationService->getPurgeDays();
        if ($days === 0) {
            $output->writeln('Purge des notifications arrêtée (notification_purge_days = 0).');
            return Command::SUCCESS;
        }
        $count = $this->notificationService->purge();
        $this->loggerService->logNotificationPurge($count, $days);
        $output->writeln(sprintf('%d notification(s) lue(s) depuis plus de %d jours supprimée(s).', $count, $days));
        return Command::SUCCESS;
    }
}
