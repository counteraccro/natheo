<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Refuse doctrine:fixtures:load hors des environnements dev et test, car la commande vide la base de données
 */

namespace App\EventListener;

use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Contracts\Translation\TranslatorInterface;

#[AsEventListener]
final readonly class FixturesLoadGuardListener
{
    private const string COMMAND = 'doctrine:fixtures:load';

    private const array ALLOWED_ENVIRONMENTS = ['dev', 'test'];

    /**
     * @param TranslatorInterface $translator
     * @param string $environment
     */
    public function __construct(
        private TranslatorInterface $translator,
        #[Autowire('%kernel.environment%')] private string $environment,
    ) {}

    /**
     * Vrai si les données de démonstration peuvent être chargées dans cet environnement
     * @param string $environment
     * @return bool
     */
    public static function isAllowedIn(string $environment): bool
    {
        return in_array($environment, self::ALLOWED_ENVIRONMENTS, true);
    }

    /**
     * @param ConsoleCommandEvent $event
     * @return void
     */
    public function __invoke(ConsoleCommandEvent $event): void
    {
        if ($event->getCommand()?->getName() !== self::COMMAND || self::isAllowedIn($this->environment)) {
            return;
        }

        $event->disableCommand();
        (new SymfonyStyle(new ArrayInput([]), $event->getOutput()))->error(
            $this->translator->trans('command.fixtures_load.refused', domain: 'command'),
        );
    }
}
