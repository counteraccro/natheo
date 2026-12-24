<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Options système de la démonstration, chargées en mode debug seulement : hors démonstration, chaque option garde
 * sa valeur par défaut
 */

namespace App\DataFixtures\Admin\System;

use App\DataFixtures\AppFixtures;
use App\Entity\Admin\System\OptionSystem;
use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Admin\Option\SystemOptions;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\OrderedFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\Yaml\Yaml;
use Symfony\Contracts\Service\Attribute\Required;

class OptionSystemFixtures extends AppFixtures implements FixtureGroupInterface, OrderedFixtureInterface
{
    const string SYSTEM_OPTION_FIXTURES_DATA_FILE = 'system' . DIRECTORY_SEPARATOR . 'system_option_fixtures_data.yaml';

    /**
     * Injecté par setter, indépendant du locator du constructeur
     * @var SystemOptions
     */
    private SystemOptions $systemOptions;

    /**
     * @param SystemOptions $systemOptions
     * @return void
     */
    #[Required]
    public function setSystemOptions(SystemOptions $systemOptions): void
    {
        $this->systemOptions = $systemOptions;
    }

    /**
     * @param ObjectManager $manager
     * @return void
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     * @throws \InvalidArgumentException pour une clé inconnue ou une valeur invalide
     */
    public function load(ObjectManager $manager): void
    {
        if (!(bool) $this->container->get('app.debug_mode')) {
            return;
        }

        $data = Yaml::parseFile($this->pathDataFixtures . self::SYSTEM_OPTION_FIXTURES_DATA_FILE);
        foreach ($data['system_option'] as $id => $value) {
            $key =
                SystemOption::tryFrom((string) $id) ??
                throw new \InvalidArgumentException(sprintf('Option système « %s » inconnue', $id));
            $error = $this->systemOptions->validate($key, $value);
            if ($error !== null) {
                throw new \InvalidArgumentException(sprintf('Valeur invalide pour l\'option « %s » : %s', $id, $error));
            }
            $option = (new OptionSystem())
                ->setKey($key->value)
                ->setValue($this->systemOptions->definition($key)->toStorage($value));
            $manager->persist($option);
        }
        $manager->flush();
    }

    public static function getGroups(): array
    {
        return [self::GROUP_SYSTEM, self::GROUP_OPTION_SYSTEM, self::GROUP_REGISTERED];
    }

    /**
     * Définition de l'ordre
     * @return int
     */
    public function getOrder(): int
    {
        return 101; // smaller means sooner
    }
}
