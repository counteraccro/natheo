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
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Service\Front\FrontThemeService;

#[Route('/admin/{_locale}/tag', name: 'admin_tag_', requirements: ['_locale' => '%app.supported_locales%'])]
#[IsGranted('ROLE_CONTRIBUTEUR')]
class TagController extends AbstractSitePreviewController
{
    /**
     * Aperçu d'un tag au rendu du thème du site public, affiché dans une iframe du formulaire qui lui envoie le tag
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
    public function preview(string $locale): Response
    {
        return $this->renderPreview(FrontThemeService::TAG_PREVIEW, $locale);
    }
}
