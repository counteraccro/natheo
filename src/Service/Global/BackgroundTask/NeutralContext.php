<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Exécute une fonction sans le visiteur : ni requête, ni utilisateur, dans la langue par défaut
 */

namespace App\Service\Global\BackgroundTask;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Translation\LocaleSwitcher;

readonly class NeutralContext
{
    public function __construct(
        private RequestStack $requestStack,
        // Sans lecture de la session, déjà fermée
        #[Autowire(service: 'security.untracked_token_storage')] private TokenStorageInterface $tokenStorage,
        private LocaleSwitcher $localeSwitcher,
        #[Autowire('%app.default_locale%')] private string $defaultLocale,
    ) {}

    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function run(callable $callback): mixed
    {
        $token = $this->tokenStorage->getToken();
        $requests = [];
        while (($request = $this->requestStack->pop()) !== null) {
            $requests[] = $request;
        }
        $this->tokenStorage->setToken(null);
        try {
            return $this->localeSwitcher->runWithLocale($this->defaultLocale, $callback);
        } finally {
            $this->tokenStorage->setToken($token);
            foreach (array_reverse($requests) as $request) {
                $this->requestStack->push($request);
            }
        }
    }
}
