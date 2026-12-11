<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 *  Service option system
 */

namespace App\Service\Front;

use App\Enum\Admin\System\Option\SystemOption;
use App\Service\Global\MarkdownService;
use League\CommonMark\Exception\CommonMarkException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class OptionSystemFrontService extends AppFrontService
{
    /**
     * Retourne true si le site est ouvert, false sinon
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function isOpenSite(): bool
    {
        return $this->getSystemOptions()->bool(SystemOption::SITE_OPEN);
    }

    /**
     * Retourne le token API utilisé par le front, chaîne vide si non configuré
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getFrontApiToken(): string
    {
        return $this->getSystemOptions()->string(SystemOption::FRONT_API_TOKEN);
    }

    /**
     * Balise meta robots des options du site, vide quand les moteurs peuvent tout indexer et suivre
     * @return array<array{name: string, value: string}>
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getMetaRobots(): array
    {
        $systemOptions = $this->getSystemOptions();
        $values = [];
        if ($systemOptions->bool(SystemOption::ROBOTS_NOINDEX)) {
            $values[] = 'noindex';
        }
        if ($systemOptions->bool(SystemOption::ROBOTS_NOFOLLOW)) {
            $values[] = 'nofollow';
        }
        return $values === [] ? [] : [['name' => 'robots', 'value' => implode(', ', $values)]];
    }

    /**
     * Scripts des options système à injecter dans la page, chaîne vide pour une option non renseignée
     * @return array{top: string, startBody: string, endBody: string}
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getFrontScripts(): array
    {
        $systemOptions = $this->getSystemOptions();
        // Un champ vidé en laissant un retour à la ligne ne compte pas comme un script
        return array_map(trim(...), [
            'top' => $systemOptions->string(SystemOption::SCRIPT_HEAD),
            'startBody' => $systemOptions->string(SystemOption::SCRIPT_BODY_START),
            'endBody' => $systemOptions->string(SystemOption::SCRIPT_BODY_END),
        ]);
    }

    /**
     * Vrai si le bandeau de consentement est activé et qu'au moins un script est renseigné
     * @param array{top: string, startBody: string, endBody: string} $scripts
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function isConsentRequired(array $scripts): bool
    {
        return $this->getSystemOptions()->bool(SystemOption::CONSENT_ENABLED) && implode('', $scripts) !== '';
    }

    /**
     * Contenu du bandeau de consentement dans la langue de la page : texte converti en HTML, libellés des boutons
     * (chaîne vide quand le thème doit afficher son propre libellé) et date de la dernière demande de consentement
     * @param string $locale
     * @return array{text: string, accept: string, refuse: string, resetAt: string|null}
     * @throws CommonMarkException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getConsent(string $locale): array
    {
        $systemOptions = $this->getSystemOptions();
        $text = $systemOptions->translated(SystemOption::CONSENT_TEXT, $locale);

        return [
            'text' => $text === '' ? '' : (new MarkdownService())->convertMarkdownToHtml($text, true),
            'accept' => $systemOptions->translated(SystemOption::CONSENT_ACCEPT_LABEL, $locale),
            'refuse' => $systemOptions->translated(SystemOption::CONSENT_REFUSE_LABEL, $locale),
            'resetAt' => $systemOptions->string(SystemOption::CONSENT_RESET_AT) ?: null,
        ];
    }
}
