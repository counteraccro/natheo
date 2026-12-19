<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Configuration des logs de production
 */

namespace App\Tests\Config;

use PHPUnit\Framework\TestCase;
use Symfony\Bundle\MonologBundle\DependencyInjection\Configuration;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\Yaml\Yaml;

class MonologProductionTest extends TestCase
{
    /**
     * Le log principal garde les requêtes en erreur, sans les canaux qui ont leur propre fichier
     * @return void
     */
    public function testMain(): void
    {
        $main = $this->getHandlers()['main'];
        $this->assertSame(['fingers_crossed', 'nested'], [$main['type'], $main['handler']]);
        $this->assertSame('ERROR', strtoupper((string) $main['action_level']));
        $this->assertSame([404, 405], array_column($main['excluded_http_codes'], 'code'));
        $this->assertSame('exclusive', $main['channels']['type']);
        $this->assertEqualsCanonicalizing(
            ['event', 'deprecation', 'auth', 'doctrine_log', 'maintenance'],
            $main['channels']['elements'],
        );
    }

    /**
     * Le fichier du log principal ne reçoit rien directement, et seules les dépréciations vont sur stderr
     * @return void
     */
    public function testNested(): void
    {
        $handlers = $this->getHandlers();
        $this->assertTrue($handlers['nested']['nested']);
        $this->assertSame('rotating_file', $handlers['nested']['type']);
        $stderr = array_filter($handlers, fn(array $handler) => $handler['path'] === 'php://stderr');
        $this->assertSame(['deprecation'], array_keys($stderr));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function getHandlers(): array
    {
        $config = Yaml::parseFile(dirname(__DIR__, 2) . '/config/packages/monolog.yaml');
        return (new Processor())->processConfiguration(new Configuration(), [
            $config['monolog'],
            $config['when@prod']['monolog'],
        ])['handlers'];
    }
}
