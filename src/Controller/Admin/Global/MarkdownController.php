<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.3
 * Controller pour le markdown
 */
namespace App\Controller\Admin\Global;

use App\Enum\Admin\Module\CoreModuleId;
use App\Service\Admin\Content\Page\PageService;
use App\Service\Admin\Module\AdminMenuBuilder;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/{_locale}/markdown', name: 'admin_markdown_', requirements: ['_locale' => '%app.supported_locales%'])]
#[IsGranted('ROLE_CONTRIBUTEUR')]
class MarkdownController extends AbstractController
{
    /**
     * Chargement des données nécessaires au markdown, null pour un module masqué
     * @param AdminMenuBuilder $menuBuilder
     * @return Response
     */
    #[Route('/ajax/load-datas', name: 'load-datas', methods: ['GET'])]
    public function loadDatas(AdminMenuBuilder $menuBuilder): Response
    {
        return $this->json([
            'media' => $menuBuilder->isModuleVisible(CoreModuleId::MEDIA->value)
                ? $this->generateUrl('admin_media_load_medias')
                : null,
            'internalLinks' => $menuBuilder->isModuleVisible(CoreModuleId::PAGE->value)
                ? $this->generateUrl('admin_markdown_internal_links')
                : null,
        ]);
    }

    /**
     * Pages proposées par le lien interne de l'éditeur Markdown
     * @param PageService $pageService
     * @return JsonResponse
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Route('/ajax/internal-links', name: 'internal_links', methods: ['GET'])]
    public function internalLinks(PageService $pageService): JsonResponse
    {
        return $this->json([
            'pages' => $pageService->getFormatedListePageForInternalLink($pageService->getLocales()['current']),
        ]);
    }
}
