<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Fixture du journal des actions
 */

namespace App\Tests\Helper\Fixtures\System;

use App\Entity\Admin\System\ActionLog;

trait ActionLogFixturesTrait
{
    /**
     * Création d'une action du journal, par défaut la modification d'un tag
     * @param array $customData
     * @param bool $persist
     * @return ActionLog
     */
    public function createActionLog(array $customData = [], bool $persist = true): ActionLog
    {
        $data = [
            'module' => 'tag',
            'action' => 'update',
            'resource' => 'AdminTag',
            'resourceId' => '1',
            'label' => 'Symfony',
            'ip' => '127.0.0.1',
        ];
        $actionLog = $this->initEntity(ActionLog::class, array_merge($data, $customData));

        if ($persist) {
            $this->persistAndFlush($actionLog);
        }
        return $actionLog;
    }
}
