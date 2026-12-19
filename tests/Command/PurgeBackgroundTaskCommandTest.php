<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de la commande natheo:background-task:purge
 */

namespace App\Tests\Command;

use App\Entity\Admin\System\BackgroundTask;
use App\Enum\Admin\System\Option\SystemOption;
use App\Tests\AppWebTestCase;
use App\Tests\Helper\LogFileTrait;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

class PurgeBackgroundTaskCommandTest extends AppWebTestCase
{
    use LogFileTrait;

    /**
     * Supprime les tâches plus anciennes que la durée de conservation, garde les plus récentes, trace la purge
     * @return void
     */
    public function testExecute(): void
    {
        $this->removeLog('maintenance');
        $this->setSystemOption(SystemOption::BACKGROUND_TASK_PURGE_DAYS, '90');
        $old = $this->createBackgroundTask(['createdAt' => new \DateTimeImmutable('-100 days')]);
        $recent = $this->createBackgroundTask(['createdAt' => new \DateTimeImmutable('-80 days')]);

        $tester = $this->executeCommand();
        $this->assertStringContainsString('de plus de 90 jours supprimée', $tester->getDisplay());
        $this->assertSame([$recent->getId()], $this->remainingIds([$old->getId(), $recent->getId()]));
        $this->assertStringContainsString('90', $this->readLog('maintenance')[0]['message']);
    }

    /**
     * Avec une conservation illimitée, aucune tâche n'est supprimée
     * @return void
     */
    public function testExecuteUnlimited(): void
    {
        $this->setSystemOption(SystemOption::BACKGROUND_TASK_PURGE_DAYS, '0');
        $old = $this->createBackgroundTask(['createdAt' => new \DateTimeImmutable('-3000 days')]);

        $tester = $this->executeCommand();
        $this->assertStringContainsString('conservé sans limite', $tester->getDisplay());
        $this->assertSame([$old->getId()], $this->remainingIds([$old->getId()]));
    }

    /**
     * @return CommandTester
     */
    private function executeCommand(): CommandTester
    {
        $tester = new CommandTester((new Application(self::$kernel))->find('natheo:background-task:purge'));
        $tester->execute([]);
        $tester->assertCommandIsSuccessful();
        return $tester;
    }

    /**
     * Identifiants encore en base parmi ceux donnés
     * @param int[] $ids
     * @return int[]
     */
    private function remainingIds(array $ids): array
    {
        $this->em->clear();
        return array_map(
            fn(BackgroundTask $task) => (int) $task->getId(),
            $this->em->getRepository(BackgroundTask::class)->findBy(['id' => $ids]),
        );
    }
}
