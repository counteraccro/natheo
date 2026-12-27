<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de DELETE /admin/faqs/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Faq;

use App\Entity\Admin\Content\Faq\Faq;
use App\Entity\Admin\Content\Faq\FaqQuestion;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Enum\Admin\Content\Page\PageContentType;

class AdminFaqDeleteTest extends AdminFaqTestCase
{
    /**
     * Suppression de la FAQ et de son arbre tracée, FAQ affichée par une page refusée en 409
     * @return void
     */
    public function testDelete(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $faq = $this->createTitledFaq($user, 'Produit', ['Achat' => ['Q1']]);
        $questionId = $faq->getFaqCategories()->first()->getFaqQuestions()->first()->getId();
        $used = $this->createTitledFaq($user, 'Support');
        $this->usePage($used);
        $id = $faq->getId();

        $this->assertEquals(204, $this->requestV2('DELETE', '/admin/faqs/' . $id, headers: $headers)->getStatusCode());
        $this->assertNull($this->reload(Faq::class, $id));
        $this->assertNull($this->reload(FaqQuestion::class, $questionId));
        $this->assertSame([['delete', 'AdminFaq', (string) $id, 'Produit']], $this->logs());

        $content = $this->assertProblem(
            $this->requestV2('DELETE', '/admin/faqs/' . $used->getId(), headers: $headers),
            409,
        );
        $this->assertSame($this->translator->trans('faq.error.delete.used', ['nb' => 1], 'faq'), $content['detail']);
        $this->assertCount(1, $this->logs());
    }

    /**
     * Brouillon seul, page et son brouillon comptés une fois : même nombre dans la liste, la fiche et le refus
     * @return void
     */
    public function testDraftUsage(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $faq = $this->createTitledFaq($user, 'Produit');

        $this->addDraft($this->createPage(), ['faq' => $faq->getId(), 'category' => null]);
        $this->assertUsed($faq, 1, $headers);

        $page = $this->createPage();
        $this->createPageContent($page, ['type' => PageContentType::FAQ->value, 'typeId' => $faq->getId()]);
        $this->assertUsed($faq, 2, $headers);

        $this->addDraft($page, ['faq' => $faq->getId(), 'category' => null]);
        $this->assertUsed($faq, 2, $headers);
    }

    /**
     * FAQ au numéro voisin et carrousel au même identifiant dans un brouillon non comptés
     * @return void
     */
    public function testOtherContentInDraft(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $faq = $this->createTitledFaq($user, 'Produit');
        $id = (int) $faq->getId();
        $this->addDraft($this->createPage(), ['faq' => $id * 10, 'carousel' => $id]);

        $response = $this->requestV2('DELETE', '/admin/faqs/' . $id, headers: $headers);
        $this->assertEquals(204, $response->getStatusCode());
    }

    /**
     * FAQ d'un autre, suppression désactivée par l'option système, If-Match périmé
     * @return void
     */
    public function testRefused(): void
    {
        $this->setAllowDelete(true);
        $headers = $this->contributorHeaders($user);
        $other = $this->createTitledFaq(null, 'Produit');
        $mine = $this->createTitledFaq($user, 'Support');

        $this->assertProblem($this->requestV2('DELETE', '/admin/faqs/' . $other->getId(), headers: $headers), 403);
        $this->assertProblem(
            $this->requestV2(
                'DELETE',
                '/admin/faqs/' . $mine->getId(),
                headers: ['HTTP_IF_MATCH' => '"perime"', ...$headers],
            ),
            412,
        );
        $this->setAllowDelete(false);
        $this->assertProblem(
            $this->requestV2('DELETE', '/admin/faqs/' . $mine->getId(), headers: $this->adminHeaders()),
            403,
        );
        $this->assertSame([], $this->logs());
    }

    /**
     * Nombre de pages de la liste, de la fiche et du message de refus
     * @param Faq $faq
     * @param int $count
     * @param array<string, string> $headers
     * @return void
     */
    private function assertUsed(Faq $faq, int $count, array $headers): void
    {
        $list = $this->decode($this->requestV2('GET', '/admin/faqs', headers: $headers));
        $this->assertSame([$count], array_column($list['member'], 'pageCount'));

        $path = '/admin/faqs/' . $faq->getId();
        $this->assertSame($count, $this->decode($this->requestV2('GET', $path, headers: $headers))['pageCount']);

        $content = $this->assertProblem($this->requestV2('DELETE', $path, headers: $headers), 409);
        $this->assertSame(
            $this->translator->trans('faq.error.delete.used', ['nb' => $count], 'faq'),
            $content['detail'],
        );
    }

    /**
     * Brouillon d'une page avec un seul bloc
     * @param Page $page
     * @param array<string, mixed> $content contenu du bloc
     * @return void
     */
    private function addDraft(Page $page, array $content): void
    {
        $draft = (new PageDraft())
            ->setPage($this->em->find(Page::class, $page->getId()))
            ->setData(['blocks' => [['content' => $content]]]);
        $this->em->persist($draft);
        $this->em->flush();
    }
}
