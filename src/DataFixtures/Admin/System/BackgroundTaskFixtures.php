<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Historique de démonstration des tâches en arrière-plan
 */

namespace App\DataFixtures\Admin\System;

use App\DataFixtures\AppFixtures;
use App\Entity\Admin\System\BackgroundTask;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskError;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskSource;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskStatus;
use App\Enum\Admin\System\BackgroundTask\BackgroundTaskType;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\OrderedFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\Yaml\Yaml;

class BackgroundTaskFixtures extends AppFixtures implements FixtureGroupInterface, OrderedFixtureInterface
{
    const BACKGROUND_TASK_FIXTURES_DATA_FILE = 'system' . DIRECTORY_SEPARATOR . 'background_task_fixtures_data.yaml';

    /**
     * @param ObjectManager $manager
     * @return void
     */
    public function load(ObjectManager $manager): void
    {
        $data = Yaml::parseFile($this->pathDataFixtures . self::BACKGROUND_TASK_FIXTURES_DATA_FILE);

        foreach ($data['background_task'] as $row) {
            $createdAt = new \DateTimeImmutable($row['date']);
            $startedAt = $createdAt->modify('+' . $row['wait'] . ' seconds');
            $error = $row['error'] ?? null;
            $manager->persist(
                (new BackgroundTask())
                    ->setType(constant(BackgroundTaskType::class . '::' . $row['type']))
                    ->setLabel($row['label'] ?? null)
                    ->setStatus(constant(BackgroundTaskStatus::class . '::' . $row['status']))
                    ->setSource(constant(BackgroundTaskSource::class . '::' . $row['source']))
                    ->setAttempts($row['attempts'] ?? 1)
                    ->setError($error === null ? null : constant(BackgroundTaskError::class . '::' . $error)->value)
                    ->setCreatedAt($createdAt)
                    ->setStartedAt($startedAt)
                    ->setFinishedAt($startedAt->modify('+' . $row['duration'] . ' seconds')),
            );
        }
        $manager->flush();
    }

    /**
     * @return array|string[]
     */
    public static function getGroups(): array
    {
        return [self::GROUP_SYSTEM];
    }

    /**
     * @return int
     */
    public function getOrder(): int
    {
        return 311;
    }
}
