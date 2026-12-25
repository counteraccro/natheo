<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Aperçu d'un carrousel au rendu du thème du site public, affiché dans le formulaire du module Carrousels
 */

namespace App\Controller\Admin\Content;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Service\Front\FrontThemeService;

#[Route('/admin/{_locale}/carousel', name: 'admin_carousel_', requirements: ['_locale' => '%app.supported_locales%'])]
#[IsGranted('ROLE_CONTRIBUTEUR')]
class CarouselController extends AbstractSitePreviewController
{
    /**
     * Aperçu d'un carrousel au rendu du thème du site public, affiché dans une iframe du formulaire qui lui envoie le carrousel
     * @param string $locale langue du titre et des légendes
     * @return Response
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[
        Route(
            '/preview/{locale}',
            name: 'preview',
            requirements: ['locale' => '%app.supported_locales%'],
            methods: ['GET'],
        ),
    ]
    public function preview(string $locale): Response
    {
        return $this->renderPreview(FrontThemeService::CAROUSEL_PREVIEW, $locale);
    }
}
