<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.2
 * Prévisualisation d'une page sur le site public : la page et ses blocs au format de l'API v2, servis en props
 * car un brouillon ou une page non publiée ne sont pas exposés par l'API
 */

namespace App\Service\Front;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\IriConverterInterface;
use App\Api\V2\Mapper\Content\Menu\MenuMapper;
use App\Api\V2\Mapper\Content\Page\PageContentMapper;
use App\Api\V2\Mapper\Content\Page\PageMapper;
use App\Api\V2\Resource\Content\Page\Page as PageResource;
use App\Api\V2\Resource\Content\Page\PageContent;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageRevision;
use App\Enum\Admin\Content\Page\PageContentType;
use App\Service\Api\Admin\Content\Page\ApiAdminPageRevisionService;
use App\Service\Api\Content\Page\ApiPageContentService;
use App\Service\Api\Content\Page\ApiPageService;
use League\CommonMark\Exception\CommonMarkException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class FrontPreviewService extends AppFrontService
{
    /**
     * @param ContainerInterface $handlers
     * @param ApiPageService $apiPageService
     * @param ApiPageContentService $apiPageContentService
     * @param ApiAdminPageRevisionService $revisionService
     * @param NormalizerInterface $normalizer
     * @param IriConverterInterface $iriConverter
     */
    public function __construct(
        #[AutowireLocator(self::HANDLERS)] ContainerInterface $handlers,
        private readonly ApiPageService $apiPageService,
        private readonly ApiPageContentService $apiPageContentService,
        private readonly ApiAdminPageRevisionService $revisionService,
        private readonly NormalizerInterface $normalizer,
        private readonly IriConverterInterface $iriConverter,
    ) {
        parent::__construct($handlers);
    }

    /**
     * Page à prévisualiser (brouillon si demandé, page non publiée sinon) et ses blocs complets ;
     * null quand la page publiée s'affiche normalement
     * @param Page $page page que l'utilisateur peut modifier
     * @param string $locale
     * @param bool $withDraft
     * @return array{page: array, contents: array}|null
     * @throws CommonMarkException
     * @throws ContainerExceptionInterface
     * @throws ExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getPreview(Page $page, string $locale, bool $withDraft): ?array
    {
        $preview = $this->apiPageService->getPreviewPageOf($page, $withDraft);
        return $preview === null ? null : $this->render($preview, $page, $locale);
    }

    /**
     * Page en cours d'édition et ses blocs : sauvegarde $revision, sinon le brouillon, sinon la page enregistrée
     * @param Page $page
     * @param string $locale
     * @param PageRevision|null $revision sauvegarde de $page
     * @return array{page: array, contents: array}
     * @throws CommonMarkException
     * @throws ContainerExceptionInterface
     * @throws ExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getEditingPreview(Page $page, string $locale, ?PageRevision $revision = null): array
    {
        $preview =
            $revision === null
                ? $this->apiPageService->getPreviewPageOf($page, true) ?? $page
                : $this->revisionService->createCopy($revision, $page);
        return $this->render($preview, $page, $locale, true);
    }

    /**
     * Page et blocs au format de l'API v2 ; une copie de travail est libérée
     * @param Page $preview page à montrer, $page ou une copie de travail
     * @param Page $page page enregistrée
     * @param string $locale
     * @param bool $keepEmptyTexts garde les blocs de texte vides, que l'éditeur doit pouvoir remplir
     * @return array{page: array, contents: array}
     * @throws CommonMarkException
     * @throws ContainerExceptionInterface
     * @throws ExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function render(Page $preview, Page $page, string $locale, bool $keepEmptyTexts = false): array
    {
        $pageMapper = new PageMapper($locale);
        try {
            $contents = $this->buildContents($preview, $locale, $keepEmptyTexts);
            $menuMapper = new MenuMapper($locale);
            $menus = array_map($menuMapper->map(...), $this->apiPageService->getMenusForPage($preview));
            $resource = $pageMapper->map($preview, menus: $menus);
        } finally {
            $this->apiPageService->releasePreviewPage($preview, $page);
        }

        $resource->id = (int) $page->getId();
        // Slugs de la page enregistrée : seuls ceux-là ont une adresse publique
        $resource->translations = $pageMapper->mapTranslations($page);
        $pageData = $this->normalizer->normalize($resource, 'jsonld', [
            'groups' => ['page:read'],
            'resource_class' => PageResource::class,
        ]);
        unset($pageData['@context']);

        // Blocs décrits à la main : ceux d'un brouillon n'ont pas d'IRI que le serializer sache générer
        $pageData['contents'] = [];
        $blocks = [];
        foreach ($contents as $content) {
            $summary = [
                '@id' => $this->contentIri($content),
                '@type' => 'PageContent',
                'id' => $content->id,
                'type' => $content->type,
                'position' => $content->position,
            ];
            $pageData['contents'][] = $summary;
            $blocks[] = $summary + [
                'content' => $this->normalizer->normalize($content->content, 'json', [
                    'groups' => ['page_content:read'],
                ]),
            ];
        }
        return ['page' => $pageData, 'contents' => $blocks];
    }

    /**
     * Blocs de la page ; ceux d'un brouillon, pas encore enregistrés, reçoivent un identifiant négatif
     * @param Page $preview
     * @param string $locale
     * @param bool $keepEmptyTexts
     * @return PageContent[]
     * @throws CommonMarkException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function buildContents(Page $preview, string $locale, bool $keepEmptyTexts): array
    {
        $contents = [];
        $newId = 0;
        $mapper = new PageContentMapper($locale);
        $pagesIri = $this->iriConverter->getIriFromResource(PageResource::class, operation: new GetCollection());
        foreach ($preview->getPageContents() as $entity) {
            $rendered = $this->apiPageContentService->getRenderedContent($entity, $locale);
            if ($rendered === null && $keepEmptyTexts && $entity->getType() === PageContentType::TEXT->value) {
                $rendered = ['type' => PageContentType::TEXT, 'html' => '', 'carousels' => []];
            }
            if ($rendered !== null) {
                $contents[] = $mapper->map($entity, $rendered, $pagesIri, $entity->getId() ?? --$newId);
            }
        }
        return $contents;
    }

    /**
     * IRI d'un bloc ; un bloc de brouillon, sans adresse dans l'API, reçoit un identifiant de nœud anonyme JSON-LD
     * @param PageContent $content
     * @return string
     */
    private function contentIri(PageContent $content): string
    {
        return $content->id > 0 ? $this->iriConverter->getIriFromResource($content) : '_:page_content' . $content->id;
    }
}
