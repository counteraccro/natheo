<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Test du refus de doctrine:fixtures:load hors des environnements dev et test
 */

namespace App\Tests\EventListener;

use App\EventListener\FixturesLoadGuardListener;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Contracts\Translation\TranslatorInterface;

class FixturesLoadGuardListenerTest extends KernelTestCase
{
    /**
     * @param string $environment
     * @param string $command
     * @param bool $allowed
     * @return void
     */
    #[DataProvider('commandProvider')]
    public function testCommand(string $environment, string $command, bool $allowed): void
    {
        $translator = static::getContainer()->get(TranslatorInterface::class);
        $output = new BufferedOutput();
        $event = new ConsoleCommandEvent(new Command($command), new ArrayInput([]), $output);

        (new FixturesLoadGuardListener($translator, $environment))($event);

        $this->assertSame($allowed, $event->commandShouldRun());
        $allowed
            ? $this->assertSame('', $output->fetch())
            : $this->assertStringContainsString('doctrine:fixtures:load', $output->fetch());
    }

    /**
     * @return iterable<string, array{string, string, bool}>
     */
    public static function commandProvider(): iterable
    {
        yield 'prod' => ['prod', 'doctrine:fixtures:load', false];
        yield 'autre environnement' => ['staging', 'doctrine:fixtures:load', false];
        yield 'dev' => ['dev', 'doctrine:fixtures:load', true];
        yield 'test' => ['test', 'doctrine:fixtures:load', true];
        yield 'autre commande en prod' => ['prod', 'cache:clear', true];
    }

    /**
     * L'écouteur est branché sur l'événement de la console
     * @return void
     */
    public function testListenerIsRegistered(): void
    {
        $listeners = static::getContainer()->get('event_dispatcher')->getListeners(ConsoleEvents::COMMAND);
        $classes = array_map(
            static fn(mixed $listener): ?string => is_array($listener) && is_object($listener[0])
                ? $listener[0]::class
                : (is_object($listener)
                    ? $listener::class
                    : null),
            $listeners,
        );

        $this->assertContains(FixturesLoadGuardListener::class, $classes);
    }
}
