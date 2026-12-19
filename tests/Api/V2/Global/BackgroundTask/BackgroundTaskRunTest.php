<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de POST /background_task_runs
 */

namespace App\Tests\Api\V2\Global\BackgroundTask;

use ApiPlatform\Metadata\Post;
use App\Api\V2\State\Processor\Global\BackgroundTask\RunBackgroundTasksProcessor;
use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Global\BackgroundTask\VisitTasks;
use App\Tests\Api\V2\AppApiV2TestCase;

class BackgroundTaskRunTest extends AppApiV2TestCase
{
    /**
     * Anonyme, même API fermée, sans corps
     * @return void
     */
    public function testPost(): void
    {
        $this->setSystemOption(SystemOption::API_OPEN, false);
        $response = $this->requestV2('POST', '/background_task_runs', self::HEADER_NONE);
        $this->assertSame(204, $response->getStatusCode());
        $this->assertSame('', (string) $response->getContent());
    }

    /**
     * L'intervalle entre deux passages s'applique
     * @return void
     */
    public function testProcessor(): void
    {
        $visitTasks = $this->createMock(VisitTasks::class);
        $visitTasks->expects($this->once())->method('run')->with(false);
        (new RunBackgroundTasksProcessor($visitTasks))->process(null, new Post());
    }
}
