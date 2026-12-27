<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests des pages et des FAQ qui affichent un carrousel : compteur et refus de suppression
 */

namespace App\Tests\Api\V2\Admin\Content\Carousel;

use App\Api\V2\Resource\Admin\Content\Carousel\AdminCarousel;
use App\Entity\Admin\Content\Carousel\Carousel;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Entity\Admin\Content\Page\PageRevision;
use App\Enum\Admin\Content\Page\PageContentType;

class AdminCarouselUsageTest extends AdminCarouselTestCase
{
    /**
     * Page en ligne, page et son brouillon comptés une fois, brouillon seul ; suppression refusée dans chaque cas
     * @return void
     */
    public function testCount(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $carousel = $this->createCarousel($user, 'Vues');
        $other = $this->createCarousel($user, 'Brouillon seul');
        $this->assertSame(0, $this->pageCount($carousel, $headers));

        $page = $this->createPage();
        $this->addBlock($page, $carousel);
        $this->addBlock($page, $carousel);
        $this->assertSame(1, $this->pageCount($carousel, $headers));
        $this->assertRefused($carousel, $headers, '1 page');

        $draft = $this->addDraft($page, ['carousel' => $carousel->getId()]);
        $this->assertSame(1, $this->pageCount($carousel, $headers));

        $this->addDraft($this->createPage(), ['carousel' => $carousel->getId()]);
        $this->assertSame(2, $this->pageCount($carousel, $headers));

        $draft = $this->em->find(PageDraft::class, $draft->getId());
        $draft?->setData(['blocks' => [['content' => ['carousel' => $other->getId(), 'zone' => 1]]]]);
        $this->em->flush();
        $this->assertSame(1, $this->pageCount($other, $headers));
        $this->assertRefused($other, $headers, '1 page');
    }

    /**
     * Autre carrousel au numéro voisin, bloc d'un autre type au même identifiant et texte imitant le JSON non comptés
     * @return void
     */
    public function testNotCounted(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $carousel = $this->createCarousel($user, 'Libre');
        $id = (int) $carousel->getId();

        $page = $this->createPage();
        $this->createPageContent($page, ['type' => PageContentType::FAQ->value, 'typeId' => $id]);
        $this->addDraft($page, [
            'faq' => $id,
            'carousel' => $id * 10,
            'translations' => [['locale' => 'fr', 'text' => '{"carousel": ' . $id . ', "carousel":' . $id . '}']],
        ]);
        $this->assertSame(0, $this->pageCount($carousel, $headers));

        $response = $this->requestV2('DELETE', '/admin/carousels/' . $id, headers: $headers);
        $this->assertEquals(204, $response->getStatusCode());
    }

    /**
     * Texte d'une seule langue, bloc et texte de la même page comptés une fois, texte d'un brouillon ; carrousel au
     * numéro voisin et révision non comptés
     * @return void
     */
    public function testTexts(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $carousel = $this->createCarousel($user, 'Vues');
        $free = $this->createCarousel($user, 'Libre');
        $id = (int) $carousel->getId();

        $page = $this->createPage();
        $this->addText($page, 'en', "Text\n\n[[carousel:" . $id . ']]');
        $this->assertSame(1, $this->pageCount($carousel, $headers));
        $this->assertRefused($carousel, $headers, '1 page');
        $this->addBlock($page, $carousel);
        $this->assertSame(1, $this->pageCount($carousel, $headers));

        $this->addDraft($this->createPage(), [
            'translations' => [['locale' => 'fr', 'text' => "Texte\n\n[[carousel:" . $id . ']]']],
        ]);
        $this->assertSame(2, $this->pageCount($carousel, $headers));

        $this->addText($page, 'fr', '[[carousel:' . $free->getId() . '0]]');
        $revision = (new PageRevision())
            ->setPage($this->em->find(Page::class, $page->getId()))
            ->setData(['blocks' => [['content' => ['text' => '[[carousel:' . $free->getId() . ']]']]]]);
        $this->em->persist($revision);
        $this->em->flush();
        $this->assertSame(0, $this->pageCount($free, $headers));
        $response = $this->requestV2('DELETE', '/admin/carousels/' . $free->getId(), headers: $headers);
        $this->assertEquals(204, $response->getStatusCode());
    }

    /**
     * FAQ désactivée comptée une fois pour deux réponses, message avec les pages et les FAQ
     * @return void
     */
    public function testFaqs(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $carousel = $this->createCarousel($user, 'Vues');
        $category = $this->createFaqCategory($this->createFaq(customData: ['disabled' => true]));
        foreach (['fr', 'en'] as $locale) {
            $this->createFaqQuestionTranslation($this->createFaqQuestion($category), [
                'locale' => $locale,
                'answer' => '[[carousel:' . $carousel->getId() . ']]',
            ]);
        }
        $this->assertSame(0, $this->pageCount($carousel, $headers));
        $path = '/admin/carousels/' . $carousel->getId();
        $this->assertSame(1, $this->decode($this->requestV2('GET', $path, headers: $headers))['faqCount']);
        $this->assertRefused($carousel, $headers, 'affiché par 1 FAQ et');

        $this->addBlock($this->createPage(), $carousel);
        $this->assertRefused($carousel, $headers, 'affiché par 1 page (brouillons compris) et 1 FAQ et');
    }

    /**
     * Nombre de pages d'un carrousel, identique dans la fiche et dans la collection
     * @param Carousel $carousel
     * @param array<string, string> $headers
     * @return int
     */
    private function pageCount(Carousel $carousel, array $headers): int
    {
        $item = $this->decode($this->requestV2('GET', '/admin/carousels/' . $carousel->getId(), headers: $headers));
        $this->assertMatchesResourceItemJsonSchema(AdminCarousel::class);
        $members = $this->decode($this->requestV2('GET', '/admin/carousels', headers: $headers))['member'];
        $this->assertMatchesResourceCollectionJsonSchema(AdminCarousel::class);
        foreach (['pageCount', 'faqCount'] as $count) {
            $this->assertSame($item[$count], array_column($members, $count, 'id')[$carousel->getId()]);
        }
        return $item['pageCount'];
    }

    /**
     * Suppression refusée en 409 avec le nombre de pages
     * @param Carousel $carousel
     * @param array<string, string> $headers
     * @param string $count
     * @return void
     */
    private function assertRefused(Carousel $carousel, array $headers, string $count): void
    {
        $content = $this->assertProblem(
            $this->requestV2('DELETE', '/admin/carousels/' . $carousel->getId(), headers: $headers),
            409,
        );
        $this->assertStringContainsString($count, $content['detail']);
    }

    /**
     * @param Page $page
     * @param Carousel $carousel
     * @return void
     */
    private function addBlock(Page $page, Carousel $carousel): void
    {
        $this->createPageContent($this->em->find(Page::class, $page->getId()), [
            'type' => PageContentType::CAROUSEL->value,
            'typeId' => $carousel->getId(),
        ]);
    }

    /**
     * Bloc texte dans une seule langue
     * @param Page $page
     * @param string $locale
     * @param string $text
     * @return void
     */
    private function addText(Page $page, string $locale, string $text): void
    {
        $block = $this->createPageContent($this->em->find(Page::class, $page->getId()), [
            'type' => PageContentType::TEXT->value,
        ]);
        $this->createPageContentTranslation($block, ['locale' => $locale, 'text' => $text]);
    }

    /**
     * Brouillon d'une page avec un seul bloc
     * @param Page $page
     * @param array<string, mixed> $content contenu du bloc
     * @return PageDraft
     */
    private function addDraft(Page $page, array $content): PageDraft
    {
        $draft = (new PageDraft())
            ->setPage($this->em->find(Page::class, $page->getId()))
            ->setData(['blocks' => [['content' => $content]]]);
        $this->em->persist($draft);
        $this->em->flush();
        return $draft;
    }
}
