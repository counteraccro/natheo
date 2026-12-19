<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de POST /admin/page_publications
 */

namespace App\Tests\Api\V2\Admin\Content\Page;

use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Content\Page\PageValidationStatus;
use Symfony\Component\HttpFoundation\Response;

class AdminPagePublicationTest extends AdminPageTestCase
{
    /**
     * Une page jamais publiée passe en ligne ; le brouillon d'une page publiée est appliqué puis supprimé
     * @return void
     */
    public function testPublish(): void
    {
        $headers = $this->contributorHeaders($user);
        $draftPage = $this->createTitledPage($user, 'Projet', ['status' => PageStatus::DRAFT->value]);
        $online = $this->createTitledPage($user, 'En ligne');
        $block = $this->createPageContent($online, ['renderBlock' => 1]);
        $this->createPageDraft($online);

        $response = $this->publish($draftPage, $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminPage::class);
        $this->assertSame('publish', $this->decode($response)['status']);

        $item = $this->decode($this->publish($online, $headers));
        $this->assertSame(['Brouillon fr', false], [$item['title'], $item['hasDraft']]);
        $this->assertSame('Texte du brouillon', $item['blocks'][0]['content']['translations'][0]['text']);
        $this->assertNotSame($block->getId(), $item['blocks'][0]['id']);
        $this->assertSame([], $this->em->getRepository(PageDraft::class)->findBy(['page' => $online->getId()]));

        $this->assertProblem($this->publish($online, $headers), 409);
        $this->assertSame(
            [
                ['publish', 'AdminPagePublication', (string) $draftPage->getId(), 'Projet'],
                ['publish', 'AdminPagePublication', (string) $online->getId(), 'Brouillon fr'],
            ],
            $this->logs(),
        );
    }

    /**
     * Validation active : refusée au contributeur, permise à l'administrateur qui valide la soumission en cours
     * @return void
     */
    public function testValidationActive(): void
    {
        $this->setPageValidation(true);
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'Projet', ['status' => PageStatus::DRAFT->value]);
        $page->setValidationStatus(PageValidationStatus::PENDING->value)->setValidationUser($user);
        $this->persistAndFlush($page);
        $adminHeaders = $this->adminHeaders($admin);
        $archived = $this->createTitledPage(null, 'Ancienne', ['status' => PageStatus::ARCHIVED->value]);
        $other = $this->createTitledPage(null, 'Autre', ['status' => PageStatus::DRAFT->value]);

        $this->assertProblem($this->publish($page, $headers), 409);
        $this->assertProblem($this->publish($other, $headers), 403);
        $item = $this->decode($this->publish($page, $adminHeaders));
        $this->assertSame(['publish', 'none'], [$item['status'], $item['validationStatus']]);
        $this->assertSame(1, $this->countNotifications($user->getId(), 'page_validation_approved'));
        $this->assertProblem($this->publish($archived, $adminHeaders), 409);
        $this->assertProblem(
            $this->requestV2(
                'POST',
                '/admin/page_publications',
                body: ['page' => '/api/v2/admin/pages/999999'],
                headers: $adminHeaders,
            ),
            404,
        );
    }

    /**
     * Slug du brouillon pris par une autre page depuis son enregistrement : publication et validation refusées en
     * 409, brouillon et soumission gardés
     * @return void
     */
    public function testDraftSlugTaken(): void
    {
        $this->setPageValidation(true);
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'En ligne');
        $draft = $this->createPageDraft($page);
        $data = $draft->getData();
        $data['translations'][0]['slug'] = 'prise';
        $this->persistAndFlush($draft->setData($data));
        $this->createTitledPage(null, 'Prise');
        $page->setValidationStatus(PageValidationStatus::PENDING->value)->setValidationUser($user);
        $this->persistAndFlush($page);
        $adminHeaders = $this->adminHeaders();

        $content = $this->assertProblem($this->publish($page, $adminHeaders), 409);
        $this->assertStringContainsString('prise', $content['detail']);
        $this->assertProblem(
            $this->requestV2(
                'POST',
                '/admin/page_validations',
                body: ['page' => '/api/v2/admin/pages/' . $page->getId(), 'decision' => 'approve'],
                headers: $adminHeaders,
            ),
            409,
        );

        $this->em->clear();
        $page = $this->em->getRepository(Page::class)->find($page->getId());
        $this->assertSame(PageValidationStatus::PENDING->value, $page->getValidationStatus());
        $this->assertSame('en-ligne', $page->getPageTranslationByLocale('fr')->getUrl());
        $this->assertCount(1, $this->em->getRepository(PageDraft::class)->findBy(['page' => $page->getId()]));
        $this->assertSame([], $this->logs());
    }

    /**
     * @param Page $page
     * @param array<string, string> $headers
     * @return Response
     */
    private function publish(Page $page, array $headers): Response
    {
        return $this->requestV2(
            'POST',
            '/admin/page_publications',
            body: ['page' => '/api/v2/admin/pages/' . $page->getId()],
            headers: $headers,
        );
    }
}
