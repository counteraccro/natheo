<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test SystemOptionExtension : lecture d'une option système du cœur ou d'un projet dans Twig
 */

namespace App\Tests\Twig\Extension\Admin\System;

use App\Enum\Admin\System\Option\OptionScope;
use App\Enum\Admin\System\Option\OptionType;
use App\Enum\Admin\System\Option\SystemOption;
use App\Repository\Admin\System\OptionSystemRepository;
use App\Service\Admin\Option\OptionCategory;
use App\Service\Admin\Option\OptionDefinition;
use App\Service\Admin\Option\OptionProviderInterface;
use App\Service\Admin\Option\OptionRegistry;
use App\Service\Admin\Option\SystemOptions;
use App\Service\Global\SupportedLocales;
use App\Tests\AppWebTestCase;
use App\Tests\Service\Admin\Option\TestOptionKey;
use App\Twig\Extension\Admin\System\SystemOptionExtension;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use function Symfony\Component\Translation\t;

class SystemOptionExtensionTest extends AppWebTestCase
{
    /**
     * Option du cœur lue par sa clé
     * @return void
     */
    public function testCoreOption(): void
    {
        $this->setSystemOption(SystemOption::SITE_NAME, 'Mon site');
        $extension = $this->container->get(SystemOptionExtension::class);
        $this->assertSame('Mon site', $extension->getValue('site_name'));
    }

    /**
     * Option déclarée par un projet avec son propre enum de clés
     * @return void
     */
    public function testProjectOption(): void
    {
        $provider = new class implements OptionProviderInterface {
            public function getCategories(): array
            {
                return [new OptionCategory('project', OptionScope::SYSTEM, t('t'), t('d'), 'globe', 100)];
            }

            public function getOptions(): array
            {
                return [
                    new OptionDefinition(
                        key: TestOptionKey::A,
                        category: 'project',
                        position: 10,
                        type: OptionType::TEXT,
                        label: t('a'),
                        default: 'valeur du projet',
                    ),
                ];
            }
        };
        $registry = new OptionRegistry([$provider]);
        $options = new SystemOptions(
            $registry,
            $this->container->get(OptionSystemRepository::class),
            $this->container->get(EventDispatcherInterface::class),
            $this->container->get(SupportedLocales::class),
            true,
        );

        $this->assertSame('valeur du projet', (new SystemOptionExtension($options, $registry))->getValue('a'));
    }

    /**
     * Une clé inconnue lève une erreur qui la nomme
     * @return void
     */
    public function testUnknownOption(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('site_nme');
        $this->container->get(SystemOptionExtension::class)->getValue('site_nme');
    }
}
