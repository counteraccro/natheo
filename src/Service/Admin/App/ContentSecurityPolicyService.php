<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Politique de sécurité du contenu des pages Vue du back-office
 */

namespace App\Service\Admin\App;

use Pentatrion\ViteBundle\Service\EntrypointsLookupCollection;
use Symfony\Component\HttpFoundation\Response;

final readonly class ContentSecurityPolicyService
{
    public function __construct(private EntrypointsLookupCollection $entrypoints) {}

    /**
     * Nonce aléatoire des scripts d'une page
     * @return string
     */
    public function createNonce(): string
    {
        return base64_encode(random_bytes(16));
    }

    /**
     * Données de démarrage encodées pour être écrites dans un script de la page
     * @param array<string, mixed> $bootstrap
     * @return string
     * @throws \JsonException
     */
    public function encodeBootstrap(array $bootstrap): string
    {
        return json_encode(
            $bootstrap,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
    }

    /**
     * Pose la CSP de la page et interdit sa mise en cache, la page portant des données de session
     * @param Response $response
     * @param string $nonce
     * @return Response
     */
    public function protect(Response $response, string $nonce): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Content-Security-Policy', $this->build($nonce));
        return $response;
    }

    /**
     * Scripts du site avec le nonce de la page, images et vidéos externes en HTTPS (textes de l'éditeur, médiathèque
     * servie par un autre hôte), serveur Vite en dev
     * @param string $nonce
     * @return string
     */
    public function build(string $nonce): string
    {
        $viteServer = $this->entrypoints->getEntrypointsLookup()->getViteServer();
        $vite = $viteServer === null ? [] : [rtrim($viteServer, '/')];
        $viteSocket = array_map(fn(string $origin): string => preg_replace('#^http#', 'ws', $origin), $vite);
        // Vite injecte les styles du serveur de dev dans des balises <style> ; hors Vite, seules celles qui portent
        // le nonce passent (éditeur de code)
        $styles = $viteServer === null ? ["'self'", "'nonce-" . $nonce . "'"] : ["'self'", "'unsafe-inline'"];

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => ["'self'", "'nonce-" . $nonce . "'", ...$vite],
            'style-src' => [...$styles, ...$vite],
            'img-src' => ["'self'", 'data:', 'https:'],
            'media-src' => ["'self'", 'https:'],
            'font-src' => ["'self'", ...$vite],
            'connect-src' => ["'self'", ...$vite, ...$viteSocket],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'frame-ancestors' => ["'self'"],
            'form-action' => ["'self'"],
        ];

        return implode(
            '; ',
            array_map(
                fn(string $name, array $sources): string => $name . ' ' . implode(' ', $sources),
                array_keys($directives),
                $directives,
            ),
        );
    }
}
