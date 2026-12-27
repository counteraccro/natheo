<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Journal des actions de démonstration, sur les contenus des autres fixtures
 */

namespace App\DataFixtures\Admin\System;

use App\DataFixtures\AppFixtures;
use App\Entity\Admin\Content\Carousel\Carousel;
use App\Entity\Admin\Content\Comment\Comment;
use App\Entity\Admin\Content\Faq\Faq;
use App\Entity\Admin\Content\Media\Media;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Tag\Tag;
use App\Entity\Admin\System\ActionLog;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\OrderedFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\Yaml\Yaml;

class ActionLogFixtures extends AppFixtures implements FixtureGroupInterface, OrderedFixtureInterface
{
    const ACTION_LOG_FIXTURES_DATA_FILE = 'system' . DIRECTORY_SEPARATOR . 'action_log_fixtures_data.yaml';

    /**
     * Entité des références de chaque module
     */
    private const ITEM_CLASSES = [
        'tag' => Tag::class,
        'page' => Page::class,
        'faq' => Faq::class,
        'carousel' => Carousel::class,
        'comment' => Comment::class,
        'media' => Media::class,
    ];

    /**
     * @param ObjectManager $manager
     * @return void
     */
    public function load(ObjectManager $manager): void
    {
        $data = Yaml::parseFile($this->pathDataFixtures . self::ACTION_LOG_FIXTURES_DATA_FILE);

        foreach ($data['action_log'] as $row) {
            $resourceId = $row['resourceId'] ?? null;
            if (isset($row['item'])) {
                $resourceId = (string) $this->getReference($row['item'], self::ITEM_CLASSES[$row['module']])->getId();
            }
            $manager->persist(
                (new ActionLog())
                    ->setUser($this->getUserReference($row['user']))
                    ->setModule($row['module'])
                    ->setAction($row['action'])
                    ->setResource($row['resource'])
                    ->setResourceId($resourceId)
                    ->setLabel($row['label'])
                    ->setChanges($row['changes'] ?? null)
                    ->setIp('127.0.0.1')
                    ->setCreatedAt(new \DateTimeImmutable($row['date'])),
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
     * Après les contenus
     * @return int
     */
    public function getOrder(): int
    {
        return 310;
    }
}
