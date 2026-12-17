<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de la commande natheo:action-log:purge
 */

namespace App\Tests\Command;

use App\Entity\Admin\System\ActionLog;
use App\Enum\Admin\System\Option\SystemOption;
use App\Tests\AppWebTestCase;
use App\Tests\Helper\LogFileTrait;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

class PurgeActionLogCommandTest extends AppWebTestCase
{
    use LogFileTrait;

    /**
     * Supprime les actions plus anciennes que la durée de conservation, garde les plus récentes, trace la purge
     * @return void
     */
    public function testExecute(): void
    {
        $this->removeLog('maintenance');
        $this->setSystemOption(SystemOption::ACTION_LOG_PURGE_DAYS, '90');
        $old = $this->createActionLog(['createdAt' => new \DateTimeImmutable('-100 days')]);
        $recent = $this->createActionLog(['createdAt' => new \DateTimeImmutable('-80 days')]);

        $tester = $this->executeCommand();
        $this->assertStringContainsString('de plus de 90 jours supprimée', $tester->getDisplay());
        $this->assertSame([$recent->getId()], $this->remainingIds([$old->getId(), $recent->getId()]));
        $this->assertStringContainsString('90', $this->readLog('maintenance')[0]['message']);
    }

    /**
     * Avec une conservation illimitée, aucune action n'est supprimée
     * @return void
     */
    public function testExecuteUnlimited(): void
    {
        $this->setSystemOption(SystemOption::ACTION_LOG_PURGE_DAYS, '0');
        $old = $this->createActionLog(['createdAt' => new \DateTimeImmutable('-3000 days')]);

        $tester = $this->executeCommand();
        $this->assertStringContainsString('conservé sans limite', $tester->getDisplay());
        $this->assertSame([$old->getId()], $this->remainingIds([$old->getId()]));
    }

    /**
     * @return CommandTester
     */
    private function executeCommand(): CommandTester
    {
        $tester = new CommandTester((new Application(self::$kernel))->find('natheo:action-log:purge'));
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
            fn(ActionLog $actionLog) => (int) $actionLog->getId(),
            $this->em->getRepository(ActionLog::class)->findBy(['id' => $ids]),
        );
    }
}
