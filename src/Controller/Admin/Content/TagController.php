<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 3.1
 * Aperçu d'un tag au rendu du thème du site public, affiché dans le formulaire du module Tags
 */

namespace App\Controller\Admin\Content;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Service\Front\FrontThemeService;
use App\Translation\Front\FrontTranslate;

#[Route('/admin/{_locale}/tag', name: 'admin_tag_', requirements: ['_locale' => '%app.supported_locales%'])]
#[IsGranted('ROLE_CONTRIBUTEUR')]
class TagController extends AbstractController
{
    /**
     * Aperçu d'un tag au rendu du thème du site public, affiché dans une iframe du formulaire qui lui envoie le tag
     * @param FrontThemeService $frontThemeService
     * @param FrontTranslate $frontTranslate
     * @param string $locale langue du libellé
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
        $theme = $frontThemeService->getPreviewTemplate(FrontThemeService::TAG_PREVIEW);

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
