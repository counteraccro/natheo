<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Charge le contenu de démonstration sans vider la base, en une transaction
 */

namespace App\Service\Api\Installation;

use Doctrine\Bundle\FixturesBundle\Loader\SymfonyFixturesLoader;
use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

readonly class InstallationDemoService
{
    /**
     * Groupes de fixtures du contenu, sans les comptes ni les réglages
     * @var string[]
     */
    private const array GROUPS = ['content', 'tools'];

    public function __construct(
        #[Autowire(service: 'doctrine.fixtures.loader')] private SymfonyFixturesLoader $loader,
        private EntityManagerInterface $entityManager,
    ) {}

    /**
     * @return void
     */
    public function load(): void
    {
        (new ORMExecutor($this->entityManager))->execute($this->loader->getFixtures(self::GROUPS), append: true);
    }
}
