<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Options système des tests
 */
namespace App\Tests\Helper\Fixtures\System;

use App\Entity\Admin\System\OptionSystem;
use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Admin\Option\SystemOptions;
use App\Tests\Helper\FakerTrait;

trait OptionSystemFixturesTrait
{
    use FakerTrait;

    /**
     * Créer une ligne d'option système, sans contrôle de sa valeur
     * @param array $customData
     * @param bool $persist
     * @return OptionSystem
     */
    public function createOptionSystem(array $customData = [], bool $persist = true): OptionSystem
    {
        $data = [
            'key' => self::getFaker()->text(),
            'value' => self::getFaker()->text(),
        ];

        $option = $this->initEntity(OptionSystem::class, array_merge($data, $customData));
        if ($persist) {
            $this->persistAndFlush($option);
        }
        return $option;
    }

    /**
     * Enregistre la valeur d'une option système, validée par sa définition
     * @param SystemOption $key
     * @param bool|string|array<string, string> $value tableau par langue pour une option traduisible
     * @return void
     */
    public function setSystemOption(SystemOption $key, bool|string|array $value): void
    {
        $this->container->get(SystemOptions::class)->set($key, $value);
    }

    /**
     * Options dont les tests ont besoin et dont la valeur diffère de la valeur par défaut
     * @return void
     */
    public function generateDefaultOptionSystem(): void
    {
        $this->setSystemOption(SystemOption::SITE_OPEN, true);
        $this->setSystemOption(SystemOption::DATA_DELETION, true);
        $this->setSystemOption(SystemOption::MEDIA_URL, 'http://dev.natheo');
        $this->setSystemOption(SystemOption::FRONT_API_TOKEN, 'front-token-test');
    }
}
