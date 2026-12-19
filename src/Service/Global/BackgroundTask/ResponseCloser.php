<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Termine la réponse envoyée au visiteur avant la fin du script, quand le serveur le permet
 */

namespace App\Service\Global\BackgroundTask;

class ResponseCloser
{
    /**
     * @return bool faux avec le module Apache et PHP-CGI, qui gardent la requête ouverte jusqu'à la fin du script
     */
    public function canClose(): bool
    {
        return function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request');
    }

    /**
     * @return void
     */
    public function close(): void
    {
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } elseif (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();
        }
    }
}
