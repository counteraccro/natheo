<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Emails du site, identiques à ceux d'une installation
 */
namespace App\DataFixtures\Admin\System;

use App\DataFixtures\AppFixtures;
use App\Service\Api\Installation\InstallationDataService;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\OrderedFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Contracts\Service\Attribute\Required;

class MailFixtures extends AppFixtures implements FixtureGroupInterface, OrderedFixtureInterface
{
    private InstallationDataService $installationDataService;

    /**
     * @param InstallationDataService $installationDataService
     * @return void
     */
    #[Required]
    public function setInstallationDataService(InstallationDataService $installationDataService): void
    {
        $this->installationDataService = $installationDataService;
    }

    /**
     * @param ObjectManager $manager
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function load(ObjectManager $manager): void
    {
        $this->installationDataService->createMails();
    }

    public static function getGroups(): array
    {
        return [self::GROUP_MAIL, self::GROUP_SYSTEM];
    }

    public function getOrder(): int
    {
        return 104;
    }
}
