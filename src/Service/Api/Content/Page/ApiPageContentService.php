<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.3
 * Service correctement formaté les pageContents d'une page pour l'API
 */

namespace App\Service\Api\Content\Page;

use App\Entity\Admin\Content\Faq\Faq;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageContent;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageContentType;
use App\Service\Api\AppApiService;
use App\Service\Global\Markdown\Carousel\CarouselBlockRenderer;
use App\Service\Global\Markdown\Carousel\CarouselReference;
use League\CommonMark\Exception\CommonMarkException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;

class ApiPageContentService extends AppApiService
{
    /**
     * Retourne un contenu de page si sa page est publiée et active
     * @param int $id
     * @return PageContent|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function findPublishedPageContent(int $id): ?PageContent
    {
        /** @var PageContent|null $pageContent */
        $pageContent = $this->findOneById(PageContent::class, $id);
        if ($pageContent === null || !$this->isPageVisible($pageContent->getPage())) {
            return null;
        }
        return $pageContent;
    }

    /**
     * Indique si un bloc a un contenu à servir dans la langue demandée : texte non vide une fois affiché, FAQ active,
     * catégorie de listing connue, carrousel actif avec une image visible
     * @param PageContent $pageContent
     * @param string $locale
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function isPageContentAvailable(PageContent $pageContent, string $locale): bool
    {
        return match (PageContentType::tryFrom((int) $pageContent->getType())) {
            PageContentType::TEXT => $this->isTextAvailable(
                (string) $pageContent->getPageContentTranslationByLocale($locale)?->getText(),
            ),
            PageContentType::FAQ => $this->findActiveFaq((int) $pageContent->getTypeId()) !== null,
            PageContentType::LISTING => PageCategory::tryFrom((int) $pageContent->getTypeId()) !== null,
            PageContentType::CAROUSEL => $this->getApiCarouselService()->isVisible((int) $pageContent->getTypeId()),
            default => false,
        };
    }

    /**
     * Indique si un texte affiche quelque chose : vide, ou limité à des carrousels absents du site, il ne montre rien
     * @param string $text
     * @return bool
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function isTextAvailable(string $text): bool
    {
        if (trim(CarouselReference::strip($text)) !== '') {
            return true;
        }
        return array_any(
            CarouselReference::findIds($text),
            fn(int $id) => $this->getApiCarouselService()->isVisible($id),
        );
    }

    /**
     * Contenu d'un bloc calculé pour l'API : HTML d'un texte, FAQ active et ses réponses en HTML, carrousels cités par
     * ces textes, catégorie et titre d'un listing, titre, format et images d'un carrousel ; null si le type est inconnu
     * ou le contenu vide dans la langue demandée
     * @param PageContent $pageContent
     * @param string $locale
     * @return array{type: PageContentType, html?: string, faq?: Faq, answers?: array<int, string>, category?: PageCategory, title?: string, carousel?: array<string, mixed>, carousels?: list<array<string, mixed>>}|null
     * @throws CommonMarkException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getRenderedContent(PageContent $pageContent, string $locale): ?array
    {
        $type = PageContentType::tryFrom((int) $pageContent->getType());
        switch ($type) {
            case PageContentType::TEXT:
                $text = (string) $pageContent->getPageContentTranslationByLocale($locale)?->getText();
                if (!$this->isTextAvailable($text)) {
                    return null;
                }
                [$html, $carousels] = $this->renderTexts([$text], $locale);
                return ['type' => $type, 'html' => $html[0], 'carousels' => $carousels];
            case PageContentType::FAQ:
                $faq = $this->findActiveFaq((int) $pageContent->getTypeId());
                if ($faq === null) {
                    return null;
                }
                [$answers, $carousels] = $this->renderTexts($this->getFaqAnswers($faq, $locale), $locale);
                return ['type' => $type, 'faq' => $faq, 'answers' => $answers, 'carousels' => $carousels];
            case PageContentType::LISTING:
                $category = PageCategory::tryFrom((int) $pageContent->getTypeId());
                return $category === null
                    ? null
                    : ['type' => $type, 'category' => $category, 'title' => $this->getListingTitle($category, $locale)];
            case PageContentType::CAROUSEL:
                $carousel = $this->getApiCarouselService()->getVisible((int) $pageContent->getTypeId(), $locale);
                return $carousel === null ? null : ['type' => $type, 'carousel' => $carousel];
        }
        return null;
    }

    /**
     * Blocs d'une page ayant un contenu à servir dans la langue demandée
     * @param Page $page
     * @param string $locale
     * @return PageContent[]
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    public function getAvailablePageContents(Page $page, string $locale): array
    {
        return array_values(
            array_filter(
                $page->getPageContents()->toArray(),
                fn(PageContent $pageContent) => $this->isPageContentAvailable($pageContent, $locale),
            ),
        );
    }

    /**
     * Retourne une FAQ active
     * @param int $id
     * @return Faq|null
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function findActiveFaq(int $id): ?Faq
    {
        /** @var Faq|null $faq */
        $faq = $this->findOneByCriteria(Faq::class, ['id' => $id, 'disabled' => false]);
        return $faq;
    }

    /**
     * Convertit des textes Markdown en HTML, liens internes résolus, vidéos avec leur couverture et repère à la place
     * des carrousels cités
     * @param array<int, string> $texts
     * @param string $locale
     * @return array{array<int, string>, list<array<string, mixed>>} HTML aux mêmes clés, puis carrousels affichés
     * @throws CommonMarkException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function renderTexts(array $texts, string $locale): array
    {
        $carousels = $this->getApiCarouselService()->getVisibleByIds(
            CarouselReference::findIds(implode("\n", $texts)),
            $locale,
        );
        $html = array_map(
            fn(string $text) => $this->getMarkdownService()->convertMarkdownToHtml(
                $this->getMarkdownEditorService()->parseMarkdown($text),
                carouselIds: array_keys($carousels),
            ),
            $texts,
        );

        // Une référence dans du code ou au milieu d'une phrase n'a pas de repère
        $all = implode("\n", $html);
        $displayed = array_filter(
            $carousels,
            fn(int $id) => str_contains($all, CarouselBlockRenderer::marker($id)),
            ARRAY_FILTER_USE_KEY,
        );
        return [$html, array_values($displayed)];
    }

    /**
     * Réponses des questions actives d'une FAQ, en Markdown, indexées par id de question
     * @param Faq $faq
     * @param string $locale
     * @return array<int, string>
     */
    private function getFaqAnswers(Faq $faq, string $locale): array
    {
        $answers = [];
        foreach ($faq->getFaqCategories() as $faqCategory) {
            foreach ($faqCategory->getFaqQuestions() as $faqQuestion) {
                if ($faqCategory->isDisabled() || $faqQuestion->isDisabled()) {
                    continue;
                }
                $answers[(int) $faqQuestion->getId()] = (string) $faqQuestion
                    ->getFaqQuestionTranslationByLocale($locale)
                    ?->getAnswer();
            }
        }
        return $answers;
    }

    /**
     * Titre d'un bloc listing traduit dans la langue demandée
     * @param PageCategory $category
     * @param string $locale
     * @return string
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function getListingTitle(PageCategory $category, string $locale): string
    {
        return $this->getTranslator()->trans(
            'page.content.listing.title',
            parameters: ['category' => $this->getPageService()->getCategoryById($category->value)],
            domain: 'page',
            locale: $locale,
        );
    }
}
