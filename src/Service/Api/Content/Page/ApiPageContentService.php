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
     * Indique si un bloc a un contenu à servir dans la langue demandée : texte non vide, FAQ active,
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
            PageContentType::TEXT => (string) $pageContent->getPageContentTranslationByLocale($locale)?->getText() !==
                '',
            PageContentType::FAQ => $this->findActiveFaq((int) $pageContent->getTypeId()) !== null,
            PageContentType::LISTING => PageCategory::tryFrom((int) $pageContent->getTypeId()) !== null,
            PageContentType::CAROUSEL => $this->getApiCarouselService()->isVisible((int) $pageContent->getTypeId()),
            default => false,
        };
    }

    /**
     * Contenu d'un bloc calculé pour l'API : HTML d'un texte, FAQ active et ses réponses en HTML, catégorie et titre
     * d'un listing, titre, format et images d'un carrousel (voir ApiCarouselService::getVisible()) ; null si le type est inconnu ou le contenu vide dans la langue demandée
     * @param PageContent $pageContent
     * @param string $locale
     * @return array{type: PageContentType, html?: string, faq?: Faq, answers?: array<int, string>, category?: PageCategory, title?: string, carousel?: array<string, mixed>}|null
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
                return $text === '' ? null : ['type' => $type, 'html' => $this->renderMarkdown($text)];
            case PageContentType::FAQ:
                $faq = $this->findActiveFaq((int) $pageContent->getTypeId());
                return $faq === null
                    ? null
                    : ['type' => $type, 'faq' => $faq, 'answers' => $this->renderFaqAnswers($faq, $locale)];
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
     * Convertit un texte Markdown en HTML, liens internes résolus et vidéos avec leur couverture
     * @param string $markdown
     * @return string
     * @throws CommonMarkException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function renderMarkdown(string $markdown): string
    {
        return $this->getMarkdownService()->convertMarkdownToHtml(
            $this->getMarkdownEditorService()->parseMarkdown($markdown),
        );
    }

    /**
     * Réponses des questions actives d'une FAQ converties en HTML, indexées par id de question
     * @param Faq $faq
     * @param string $locale
     * @return array<int, string>
     * @throws CommonMarkException
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function renderFaqAnswers(Faq $faq, string $locale): array
    {
        $answers = [];
        foreach ($faq->getFaqCategories() as $faqCategory) {
            foreach ($faqCategory->getFaqQuestions() as $faqQuestion) {
                if ($faqCategory->isDisabled() || $faqQuestion->isDisabled()) {
                    continue;
                }
                $answer = (string) $faqQuestion->getFaqQuestionTranslationByLocale($locale)?->getAnswer();
                $answers[(int) $faqQuestion->getId()] = $this->renderMarkdown($answer);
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
