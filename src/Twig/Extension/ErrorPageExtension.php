<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Langue des pages d'erreur, lue dans la requête du visiteur
 */

namespace App\Twig\Extension;

use App\Service\Global\RequestLocale;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Attribute\AsTwigFunction;

final readonly class ErrorPageExtension
{
    public function __construct(private RequestLocale $requestLocale, private RequestStack $requestStack) {}

    /**
     * @return string
     */
    #[AsTwigFunction('error_page_locale')]
    public function getLocale(): string
    {
        return $this->requestLocale->get($this->requestStack->getMainRequest());
    }
}
