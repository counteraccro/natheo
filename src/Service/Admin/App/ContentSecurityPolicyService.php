<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Politique de sécurité du contenu des pages Vue du back-office
 */

namespace App\Service\Admin\App;

use Pentatrion\ViteBundle\Service\EntrypointsLookupCollection;

final readonly class ContentSecurityPolicyService
{
    public function __construct(private EntrypointsLookupCollection $entrypoints) {}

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
        // Vite injecte les styles du serveur de dev dans des balises <style>
        $styles = $viteServer === null ? ["'self'"] : ["'self'", "'unsafe-inline'"];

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
