<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Dirige vers l'installation tant que le site n'est pas installé, et la ferme une fois qu'il l'est
 */

namespace App\EventListener;

use App\Api\V2\Resource\Installation\Installation;
use App\Service\Global\SupportedLocales;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Entre le routeur (32) et la langue de l'API (20), avant toute lecture de la base
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 24)]
final readonly class InstallationListener
{
    private const string PAGE_ROUTE = 'installation';

    public function __construct(
        #[Autowire('%app.installed%')] private bool $installed,
        #[Autowire('%app.default_locale%')] private string $defaultLocale,
        private SupportedLocales $supportedLocales,
        private UrlGeneratorInterface $urlGenerator,
    ) {}

    /**
     * @param RequestEvent $event
     * @return void
     */
    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $route = (string) $request->attributes->get('_route');
        if (!$event->isMainRequest() || str_starts_with($route, '_profiler') || str_starts_with($route, '_wdt')) {
            return;
        }

        $isInstallation =
            $route === self::PAGE_ROUTE || $request->attributes->get('_api_resource_class') === Installation::class;
        if ($this->installed) {
            if (
                $isInstallation &&
                $request->attributes->get('_api_operation_name') !== Installation::WORKER_OPERATION
            ) {
                throw new NotFoundHttpException();
            }
            return;
        }
        if ($isInstallation) {
            return;
        }
        if (str_starts_with($request->getPathInfo(), '/api/')) {
            throw new ServiceUnavailableHttpException(message: 'Site not installed');
        }
        $event->setResponse(
            new RedirectResponse(
                $this->urlGenerator->generate(self::PAGE_ROUTE, ['_locale' => $this->getLocale($request)]),
            ),
        );
    }

    /**
     * Langue de l'adresse demandée, sinon celle du navigateur
     * @param Request $request
     * @return string
     */
    private function getLocale(Request $request): string
    {
        $locales = $this->supportedLocales->getAll();
        $locale = $request->attributes->get('_locale') ?? $request->attributes->get('locale');
        if (in_array($locale, $locales, true)) {
            return $locale;
        }
        $default = [$this->defaultLocale, ...array_diff($locales, [$this->defaultLocale])];
        return $request->getPreferredLanguage($default) ?? $this->defaultLocale;
    }
}
