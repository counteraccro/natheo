<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test du registre des options
 */

namespace App\Tests\Service\Admin\Option;

use App\Enum\Admin\System\Option\OptionScope;
use App\Enum\Admin\System\Option\OptionType;
use App\Enum\Admin\System\Option\SystemOption;
use App\Enum\Admin\System\Option\UserOption;
use App\Service\Admin\Option\OptionCategory;
use App\Service\Admin\Option\OptionDefinition;
use App\Service\Admin\Option\OptionProviderInterface;
use App\Service\Admin\Option\OptionRegistry;
use App\Tests\AppWebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

use function Symfony\Component\Translation\t;

class OptionRegistryTest extends AppWebTestCase
{
    /**
     * Chaque clé du cœur est déclarée une fois, dans une catégorie de sa portée
     * @return void
     */
    public function testCoreOptions(): void
    {
        $registry = $this->container->get(OptionRegistry::class);
        $system = $registry->getOptions(OptionScope::SYSTEM);
        $user = $registry->getOptions(OptionScope::USER);

        $this->assertSame(array_column(SystemOption::cases(), 'value'), array_keys($system));
        $this->assertSame(array_column(UserOption::cases(), 'value'), array_keys($user));
        $this->assertSame(
            ['site', 'footer', 'scripts', 'seo', 'admin', 'mail', 'notification', 'comment', 'media', 'api', 'log'],
            array_keys($registry->getCategories(OptionScope::SYSTEM)),
        );
        $this->assertSame(['interface', 'personal_data'], array_keys($registry->getCategories(OptionScope::USER)));
        $this->assertSame('site_name', array_key_first($system));
        $this->assertSame(
            SystemOption::ITEMS_PER_PAGE,
            $registry->get(OptionScope::USER, UserOption::ITEMS_PER_PAGE)->defaultFrom,
        );
        $this->assertNull($registry->find(OptionScope::USER, 'site_name'));
    }

    /**
     * Les options se rangent par catégorie puis par position, quel que soit l'ordre des fournisseurs
     * @return void
     */
    public function testOrder(): void
    {
        $registry = new OptionRegistry([
            $this->provider([], [$this->option('b', 'second', 20), $this->option('c', 'first', 5)]),
            $this->provider(
                [$this->category('second', 20), $this->category('first', 10)],
                [$this->option('a', 'second', 10)],
            ),
        ]);

        $this->assertSame(['first', 'second'], array_keys($registry->getCategories(OptionScope::SYSTEM)));
        $this->assertSame(['c', 'a', 'b'], array_keys($registry->getOptions(OptionScope::SYSTEM)));
    }

    /**
     * Une définition incohérente arrête la construction du registre
     * @param OptionCategory[] $categories
     * @param OptionDefinition[] $options
     * @return void
     */
    #[DataProvider('invalidProvider')]
    public function testInvalid(array $categories, array $options): void
    {
        $registry = new OptionRegistry([$this->provider($categories, $options)]);
        $this->expectException(\LogicException::class);
        $registry->getOptions(OptionScope::SYSTEM);
    }

    /**
     * @return array<string, array{0: OptionCategory[], 1: OptionDefinition[]}>
     */
    public static function invalidProvider(): array
    {
        $test = new self('invalidProvider');
        $category = $test->category('cat', 10);
        return [
            'catégorie en double' => [[$category, $category], []],
            'option en double' => [[$category], [$test->option('a', 'cat'), $test->option('a', 'cat')]],
            'catégorie inconnue' => [[$category], [$test->option('a', 'autre')]],
            'liste sans choix' => [[$category], [$test->option('a', 'cat', type: OptionType::CHOICE)]],
            'défaut hors des choix' => [
                [$category],
                [$test->option('a', 'cat', type: OptionType::CHOICE, default: 'z', choices: ['y' => 'Y'])],
            ],
            'booléen sans booléen' => [[$category], [$test->option('a', 'cat', type: OptionType::BOOLEAN)]],
            'texte utilisateur' => [
                [new OptionCategory('cat', OptionScope::USER, t('t'), t('d'), 'globe', 10)],
                [$test->option('a', 'cat')],
            ],
            'traduisible non texte' => [
                [$category],
                [$test->option('a', 'cat', type: OptionType::URL, translatable: true)],
            ],
        ];
    }

    /**
     * @param OptionCategory[] $categories
     * @param OptionDefinition[] $options
     * @return OptionProviderInterface
     */
    private function provider(array $categories, array $options): OptionProviderInterface
    {
        return new class ($categories, $options) implements OptionProviderInterface {
            public function __construct(private array $categories, private array $options) {}

            public function getCategories(): array
            {
                return $this->categories;
            }

            public function getOptions(): array
            {
                return $this->options;
            }
        };
    }

    /**
     * @param string $id
     * @param int $position
     * @return OptionCategory
     */
    private function category(string $id, int $position): OptionCategory
    {
        return new OptionCategory($id, OptionScope::SYSTEM, t('t'), t('d'), 'globe', $position);
    }

    /**
     * @param string $id
     * @param string $category
     * @param int $position
     * @param OptionType $type
     * @param bool|string $default
     * @param array<string, string> $choices
     * @param bool $translatable
     * @return OptionDefinition
     */
    private function option(
        string $id,
        string $category,
        int $position = 10,
        OptionType $type = OptionType::TEXT,
        bool|string $default = '',
        array $choices = [],
        bool $translatable = false,
    ): OptionDefinition {
        return new OptionDefinition(
            key: TestOptionKey::from($id),
            category: $category,
            position: $position,
            type: $type,
            label: t($id),
            default: $default,
            choices: $choices,
            translatable: $translatable,
        );
    }
}
