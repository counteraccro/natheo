<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Base des aperçus au rendu du thème du site public, affichés dans une iframe d'un formulaire du back-office
 */

namespace App\Controller\Admin\Content;

use App\Service\Front\FrontThemeService;
use App\Translation\Front\FrontTranslate;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;

abstract class AbstractSitePreviewController extends AbstractController
{
    public function __construct(
        private readonly FrontThemeService $frontThemeService,
        private readonly FrontTranslate $frontTranslate,
    ) {}

    /**
     * Page d'aperçu du thème actif, qui reçoit ses données du formulaire
     * @param string $preview gabarit d'aperçu, constante de FrontThemeService
     * @param string $locale langue du contenu
     * @return Response
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    protected function renderPreview(string $preview, string $locale): Response
    {
        $theme = $this->frontThemeService->getPreviewTemplate($preview);

        $response = $this->render($theme['template'], [
            'urls' => $this->frontThemeService->getUrls(),
            'datas' => $this->frontThemeService->getDatas($locale),
            'translate' => $this->frontTranslate->getTranslate($locale),
            'scriptsTag' => $theme['scriptsTag'],
            'theme' => $theme['theme'],
            'locale' => $locale,
        ]);
        $response->headers->set('X-Robots-Tag', 'noindex');
        return $response;
    }
}
