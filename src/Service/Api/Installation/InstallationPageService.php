<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Données de démarrage de la page d'installation, dans toutes les langues pour en changer sans la recharger
 */

namespace App\Service\Api\Installation;

use App\Enum\Admin\System\Information\NatheoCommand;
use App\Enum\Admin\System\Information\NatheoCommandUsage;
use App\Enum\Installation\DatabaseServer;
use App\Service\Api\System\TranslationCatalogueService;
use App\Service\Global\SupportedLocales;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

readonly class InstallationPageService
{
    /**
     * Domaines de traduction envoyés avec la page
     * @var string[]
     */
    private const array DOMAINS = ['admin_ui', 'installation'];

    public function __construct(
        private TranslationCatalogueService $catalogueService,
        private SupportedLocales $supportedLocales,
        private UrlGeneratorInterface $urlGenerator,
        private TranslatorInterface $translator,
        #[Autowire('%app.api_v2.prefix%')] private string $apiPrefix,
    ) {}

    /**
     * @param string $locale langue affichée
     * @return array{locale: string, api: string, databaseServers: array<string, string>, languages: array<string, array<string, mixed>>}
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getBootstrap(string $locale): array
    {
        $languages = [];
        foreach ($this->supportedLocales->getAll() as $language) {
            $messages = [];
            foreach (self::DOMAINS as $domain) {
                $messages[$domain] = (object) $this->catalogueService->getMessages($domain, $language);
            }
            $languages[$language] = [
                'name' => mb_convert_case(\Locale::getDisplayLanguage($language, $language), MB_CASE_TITLE),
                'messages' => $messages,
                'commands' => $this->getCommands($language),
                'urls' => [
                    'page' => $this->urlGenerator->generate('installation', ['_locale' => $language]),
                    'login' => $this->urlGenerator->generate('auth_user_login', ['_locale' => $language]),
                ],
            ];
        }
        return [
            'locale' => $locale,
            'api' => $this->apiPrefix,
            'databaseServers' => DatabaseServer::labels(),
            'languages' => $languages,
        ];
    }

    /**
     * Commandes à programmer sur le serveur après l'installation
     * @param string $locale
     * @return list<array{line: string, description: string, usage: string}>
     */
    private function getCommands(string $locale): array
    {
        $commands = array_filter(
            NatheoCommand::cases(),
            fn(NatheoCommand $command) => in_array(
                $command->usage(),
                [NatheoCommandUsage::WORKER, NatheoCommandUsage::SCHEDULE],
                true,
            ),
        );
        return array_map(
            fn(NatheoCommand $command) => [
                'line' => 'php bin/console ' . $command->value,
                'description' => $command->description()->trans($this->translator, $locale),
                'usage' => $command->usage()->getSlug(),
            ],
            array_values($commands),
        );
    }
}
