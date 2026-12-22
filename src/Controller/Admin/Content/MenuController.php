<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Controller de l'aperçu des menus au rendu du thème du site
 */

namespace App\Controller\Admin\Content;

use App\Service\Front\FrontThemeService;
use App\Translation\Front\FrontTranslate;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/{_locale}/menu', name: 'admin_menu_', requirements: ['_locale' => '%app.supported_locales%'])]
#[IsGranted('ROLE_CONTRIBUTEUR')]
class MenuController extends AbstractController
{
    /**
     * Aperçu d'un menu avec le thème du site public, affiché dans une iframe de l'éditeur qui lui envoie le menu
     * @param FrontThemeService $frontThemeService
     * @param FrontTranslate $frontTranslate
     * @param string $locale langue du contenu du menu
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
    public function preview(
        FrontThemeService $frontThemeService,
        FrontTranslate $frontTranslate,
        string $locale,
    ): Response {
        $theme = $frontThemeService->getPreviewTemplate(FrontThemeService::MENU_PREVIEW);

        $response = $this->render($theme['template'], [
            'urls' => $frontThemeService->getUrls(),
            'datas' => $frontThemeService->getDatas($locale),
            'translate' => $frontTranslate->getTranslate($locale),
            'scriptsTag' => $theme['scriptsTag'],
            'theme' => $theme['theme'],
            'locale' => $locale,
        ]);
        $response->headers->set('X-Robots-Tag', 'noindex');
        return $response;
    }
}
