<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests des opérations d'administration ouvertes à une session du site public, pour modifier une page depuis le site
 */

namespace App\Tests\Api\V2\Admin\Content\Page;

use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Page\PageStatus;

class SitePageEditingTest extends AdminPageTestCase
{
    /**
     * En-têtes d'une session d'un nouveau contributeur, ouverte par le token du site public
     * @param User|null $user rempli avec le contributeur créé
     * @return array<string, string>
     */
    private function siteHeaders(?User &$user = null): array
    {
        $user = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        return $this->sessionHeaders($user);
    }

    /**
     * Page publiée : brouillon, sauvegarde automatique, publication et abandon
     * @return void
     */
    public function testPublishedPage(): void
    {
        $headers = $this->siteHeaders($user);
        $page = $this->createTitledPage($user, 'En ligne');
        $id = $page->getId();
        $iri = '/api/v2/admin/pages/' . $id;
        $draft = '/admin/page_drafts/' . $id;

        $this->assertEquals(200, $this->requestV2('GET', '/admin/pages/' . $id, headers: $headers)->getStatusCode());
        $revision = $this->requestV2(
            'POST',
            '/admin/page_revisions',
            body: ['page' => $iri, 'content' => $this->pageBody('Saisie')],
            headers: $headers,
        );
        $this->assertEquals(201, $revision->getStatusCode());
        $revisions = '/admin/page_revisions';
        foreach ([$revisions . '?page=' . $id, $revisions . '/' . $this->decode($revision)['id']] as $path) {
            $this->assertEquals(200, $this->requestV2('GET', $path, headers: $headers)->getStatusCode(), $path);
        }

        $body = $this->pageBody('Suite');
        $response = $this->requestV2('PUT', $draft, body: $body, headers: $headers);
        $this->assertContains($response->getStatusCode(), [200, 201]);
        $this->assertEquals(200, $this->requestV2('GET', $draft, headers: $headers)->getStatusCode());
        $this->assertEquals(204, $this->requestV2('DELETE', $draft, headers: $headers)->getStatusCode());

        $this->requestV2('PUT', $draft, body: $body, headers: $headers);
        $response = $this->requestV2('POST', '/admin/page_publications', body: ['page' => $iri], headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSame('Suite fr', $this->reload(Page::class, $id)?->getPageTranslationByLocale('fr')?->getTitre());
    }

    /**
     * Page jamais publiée modifiée directement, puis soumise à validation
     * @return void
     */
    public function testUnpublishedPage(): void
    {
        $this->setPageValidation(true);
        $headers = $this->siteHeaders($user);
        $page = $this->createTitledPage($user, 'Projet', ['status' => PageStatus::DRAFT->value]);
        $path = '/admin/pages/' . $page->getId();

        $response = $this->requestV2('PATCH', $path, body: ['headerImage' => '/image.png'], headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSame('/image.png', $this->decode($response)['headerImage']);

        $response = $this->requestV2(
            'POST',
            '/admin/page_validations',
            body: ['page' => '/api/v2' . $path, 'decision' => 'submit'],
            headers: $headers,
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSame('pending', $this->decode($response)['validationStatus']);
    }

    /**
     * Lectures dont l'éditeur a besoin pour choisir un contenu et afficher ses textes
     * @return void
     */
    public function testEditorReads(): void
    {
        $headers = $this->siteHeaders($user);
        $faq = $this->createFaq($user);
        $carousel = $this->createCarousel($user, 'Vues', [($media = $this->createMedia())]);
        $paths = [
            '/admin/pages',
            '/admin/faqs',
            '/admin/faqs/' . $faq->getId(),
            '/admin/carousels',
            '/admin/carousels/' . $carousel->getId(),
            '/admin/medias',
            '/admin/medias/' . $media->getId(),
            '/admin/media_folders',
            '/admin/modules',
            '/admin/translations/admin_ui',
        ];
        foreach ($paths as $path) {
            $this->assertEquals(200, $this->requestV2('GET', $path, headers: $headers)->getStatusCode(), $path);
        }
    }

    /**
     * Page d'un autre, membre sans rôle, token d'API sans utilisateur et visiteur
     * @return void
     */
    public function testRights(): void
    {
        $headers = $this->siteHeaders();
        $page = $this->createTitledPage(null, 'Autre');
        $draft = '/admin/page_drafts/' . $page->getId();
        $body = $this->pageBody('Version');
        $member = $this->sessionHeaders($this->createUser(['disabled' => false, 'anonymous' => false]));

        $this->assertProblem($this->requestV2('PUT', $draft, body: $body, headers: $headers), 403);
        $this->assertProblem($this->requestV2('PUT', $draft, body: $body, headers: $member), 403);
        foreach (['/admin/pages', '/admin/faqs', '/admin/medias'] as $path) {
            $this->assertProblem($this->requestV2('GET', $path, headers: $member), 403);
        }
        foreach (['/admin/pages', '/admin/medias', '/admin/modules', '/admin/translations/admin_ui'] as $path) {
            $this->assertProblem($this->requestV2('GET', $path, self::HEADER_ADMIN), 403);
            $this->assertProblem($this->requestV2('GET', $path, self::HEADER_NONE), 401);
        }
        $this->assertProblem($this->requestV2('PUT', $draft, self::HEADER_WRITE, $body), 403);
    }

    /**
     * Le reste de l'administration est réservé au back-office
     * @return void
     */
    public function testBackOfficeOnly(): void
    {
        $headers = $this->siteHeaders($user);
        $page = $this->createTitledPage($user, 'En ligne');
        $calls = [
            ['POST', '/admin/pages', $this->pageBody('Nouvelle')],
            ['DELETE', '/admin/pages/' . $page->getId(), null],
            ['GET', '/admin/menus', null],
            ['GET', '/admin/tags', null],
            ['GET', '/admin/menu_items', null],
            ['POST', '/admin/media_folders', ['name' => 'Dossier']],
        ];
        foreach ($calls as [$method, $path, $body]) {
            $this->assertProblem($this->requestV2($method, $path, body: $body, headers: $headers), 403);
        }
    }

    /**
     * Menus de la page inchangés acceptés, changés refusés depuis le site seulement
     * @return void
     */
    public function testMenus(): void
    {
        $headers = $this->siteHeaders($user);
        $backOffice = $this->adminSessionHeaders($user);
        $page = $this->createTitledPage($user, 'En ligne');
        $menu = $this->createMenu($user, ['disabled' => false, 'position' => MenuPosition::POSITION_LEFT->value]);
        $other = $this->createMenu($user, ['disabled' => false, 'position' => MenuPosition::POSITION_FOOTER->value]);
        $page->addMenu($menu);
        $this->persistAndFlush($page);

        $draft = '/admin/page_drafts/' . $page->getId();
        $iri = '/api/v2/admin/menus/';
        $body = $this->pageBody('Version');
        $kept = [...$body, 'menus' => [$iri . $menu->getId()]];
        $changed = [...$body, 'menus' => [$iri . $menu->getId(), $iri . $other->getId()]];
        $revision = fn(array $content) => [
            'page' => '/api/v2/admin/pages/' . $page->getId(),
            'content' => $content,
        ];

        foreach ([$changed, [...$body, 'menus' => []]] as $content) {
            $problem = $this->assertProblem($this->requestV2('PUT', $draft, body: $content, headers: $headers), 403);
            $this->assertSame('Les menus de la page se modifient dans le back-office.', $problem['detail']);
            $this->assertProblem(
                $this->requestV2('POST', '/admin/page_revisions', body: $revision($content), headers: $headers),
                403,
            );
        }
        $this->assertEquals(0, $this->em->getRepository(PageDraft::class)->count([]));

        foreach ([$kept, $body] as $content) {
            $response = $this->requestV2('PUT', $draft, body: $content, headers: $headers);
            $this->assertContains($response->getStatusCode(), [200, 201]);
            $this->assertSame([$menu->getId()], array_column($this->decode($response)['menus'], 'id'));
            $response = $this->requestV2('POST', '/admin/page_revisions', body: $revision($content), headers: $headers);
            $this->assertEquals(201, $response->getStatusCode());
        }

        // Menus changés dans le brouillon depuis le back-office : ce sont eux que le site doit garder
        $this->assertEquals(
            200,
            $this->requestV2('PUT', $draft, body: $changed, headers: $backOffice)->getStatusCode(),
        );
        $this->assertEquals(200, $this->requestV2('PUT', $draft, body: $changed, headers: $headers)->getStatusCode());
        $this->assertProblem($this->requestV2('PUT', $draft, body: $kept, headers: $headers), 403);
        $this->assertProblem($this->requestV2('PUT', $draft, body: $body, headers: $headers), 403);
    }

    /**
     * Menus d'une page jamais publiée
     * @return void
     */
    public function testMenusOfUnpublishedPage(): void
    {
        $headers = $this->siteHeaders($user);
        $page = $this->createTitledPage($user, 'Projet', ['status' => PageStatus::DRAFT->value]);
        $backOffice = $this->adminSessionHeaders($user);
        $menu = $this->createMenu($user, ['disabled' => false, 'position' => MenuPosition::POSITION_LEFT->value]);
        $path = '/admin/pages/' . $page->getId();
        $body = ['menus' => ['/api/v2/admin/menus/' . $menu->getId()]];

        $this->assertProblem($this->requestV2('PATCH', $path, body: $body, headers: $headers), 403);
        $this->assertEquals(
            200,
            $this->requestV2('PATCH', $path, body: ['menus' => []], headers: $headers)->getStatusCode(),
        );
        $this->assertEquals(200, $this->requestV2('PATCH', $path, body: $body, headers: $backOffice)->getStatusCode());
    }

    /**
     * Archivage, activation, landing page et sauvegarde d'une nouvelle page réservés au back-office
     * @return void
     */
    public function testStateAndNewPage(): void
    {
        $headers = $this->siteHeaders($user);
        $page = $this->createTitledPage($user, 'En ligne');
        $path = '/admin/pages/' . $page->getId();
        foreach ([['status' => 'archived'], ['disabled' => true], ['landingPage' => true]] as $body) {
            $this->assertProblem($this->requestV2('PATCH', $path, body: $body, headers: $headers), 403);
        }
        $saved = $this->reload(Page::class, $page->getId());
        $this->assertSame([PageStatus::PUBLISH->value, false], [$saved?->getStatus(), $saved?->isDisabled()]);

        $revision = ['content' => $this->pageBody('Nouvelle')];
        $this->assertProblem(
            $this->requestV2('POST', '/admin/page_revisions', body: $revision, headers: $headers),
            403,
        );
    }
}
