<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests du repository du journal des actions
 */

namespace App\Tests\Repository\Admin\System;

use App\Entity\Admin\System\ActionLog;
use App\Repository\Admin\System\ActionLogRepository;
use App\Tests\AppWebTestCase;

class ActionLogRepositoryTest extends AppWebTestCase
{
    /**
     * Test méthode purgeBefore() : supprime en plusieurs lots les actions antérieures à la date, garde les autres
     * @return void
     */
    public function testPurgeBefore(): void
    {
        $limit = new \DateTimeImmutable('-5000 days');
        $old = [];
        for ($i = 1; $i <= 5; $i++) {
            $old[] = $this->createActionLog(['createdAt' => $limit->modify('-' . $i . ' days')])->getId();
        }
        $kept = [
            $this->createActionLog(['createdAt' => $limit->modify('+1 day')])->getId(),
            $this->createActionLog()->getId(),
        ];

        $this->assertSame(5, $this->getRepository()->purgeBefore($limit, 2));

        $this->em->clear();
        $remaining = array_map(
            fn(ActionLog $actionLog) => $actionLog->getId(),
            $this->getRepository()->findBy(['id' => [...$old, ...$kept]]),
        );
        $this->assertEqualsCanonicalizing($kept, $remaining);
    }

    /**
     * @return ActionLogRepository
     */
    private function getRepository(): ActionLogRepository
    {
        /** @var ActionLogRepository $repository */
        $repository = $this->em->getRepository(ActionLog::class);
        return $repository;
    }
}
