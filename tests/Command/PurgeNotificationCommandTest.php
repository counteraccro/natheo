<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de la commande natheo:notification:purge
 */

namespace App\Tests\Command;

use App\Entity\Admin\Notification;
use App\Tests\AppWebTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

class PurgeNotificationCommandTest extends AppWebTestCase
{
    /**
     * Supprime les notifications lues plus anciennes que la purge, pour tous les utilisateurs
     * @return void
     */
    public function testExecute(): void
    {
        $first = $this->createUserContributeur();
        $second = $this->createUserContributeur();
        $oldRead = $this->createNotification($first, ['read' => true]);
        $otherOldRead = $this->createNotification($second, ['read' => true]);
        $oldUnread = $this->createNotification($first, ['read' => false]);
        $recentRead = $this->createNotification($second, ['read' => true]);
        $this->em
            ->createQuery('UPDATE ' . Notification::class . ' n SET n.createdAt = :date WHERE n.id IN (:ids)')
            ->setParameter('date', new \DateTimeImmutable('-400 days'))
            ->setParameter('ids', [$oldRead->getId(), $otherOldRead->getId(), $oldUnread->getId()])
            ->execute();
        $ids = [$oldRead->getId(), $otherOldRead->getId(), $oldUnread->getId(), $recentRead->getId()];

        $tester = new CommandTester((new Application(self::$kernel))->find('natheo:notification:purge'));
        $tester->execute([]);
        $tester->assertCommandIsSuccessful();
        $this->assertStringContainsString('2 notification(s)', $tester->getDisplay());

        $this->em->clear();
        $remaining = array_map(
            fn(Notification $notification) => $notification->getId(),
            $this->em->getRepository(Notification::class)->findBy(['id' => $ids]),
        );
        $this->assertEqualsCanonicalizing([$oldUnread->getId(), $recentRead->getId()], $remaining);
    }
}
