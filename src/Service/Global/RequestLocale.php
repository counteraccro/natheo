<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Langue d'une requête, même quand aucune route ne correspond à son adresse
 */

namespace App\Service\Global;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;

final readonly class RequestLocale
{
    public function __construct(
        private SupportedLocales $supportedLocales,
        #[Autowire('%app.default_locale%')] private string $defaultLocale,
    ) {}

    /**
     * Langue de la route, sinon d'un des deux premiers segments de l'adresse, sinon du navigateur
     * @param Request|null $request
     * @return string
     */
    public function get(?Request $request): string
    {
        if ($request === null) {
            return $this->defaultLocale;
        }
        $locales = $this->supportedLocales->getAll();
        $candidates = [
            $request->attributes->get('_locale'),
            $request->attributes->get('locale'),
            ...array_slice(explode('/', trim($request->getPathInfo(), '/')), 0, 2),
        ];
        foreach ($candidates as $candidate) {
            if (in_array($candidate, $locales, true)) {
                return $candidate;
            }
        }
        $default = [$this->defaultLocale, ...array_diff($locales, [$this->defaultLocale])];
        return $request->getPreferredLanguage($default) ?? $this->defaultLocale;
    }
}
