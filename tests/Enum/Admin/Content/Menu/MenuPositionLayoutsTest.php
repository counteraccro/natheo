<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Positions et types de menu de l'écran (menuLayouts.ts) identiques à ceux du serveur
 */

namespace App\Tests\Enum\Admin\Content\Menu;

use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use PHPUnit\Framework\TestCase;

class MenuPositionLayoutsTest extends TestCase
{
    /**
     * Positions et types écrits par le test Vitest menuLayouts.spec.ts
     */
    private const string LAYOUTS = __DIR__ . '/../../../../js/fixtures/menu/layouts.json';

    /**
     * Chaque position du serveur a les mêmes types à l'écran, sans position en plus
     * @return void
     */
    public function testLayoutsMatchServer(): void
    {
        $layouts = json_decode((string) file_get_contents(self::LAYOUTS), true, flags: JSON_THROW_ON_ERROR);

        $expected = [];
        foreach (MenuPosition::cases() as $position) {
            $types = array_map(fn(MenuType $type) => $type->getSlug(), $position->getTypes());
            sort($types);
            $expected[$position->getSlug()] = $types;
        }
        $actual = array_map(function (array $types) {
            sort($types);
            return $types;
        }, $layouts);
        ksort($expected);
        ksort($actual);

        $this->assertSame($expected, $actual);
    }
}
