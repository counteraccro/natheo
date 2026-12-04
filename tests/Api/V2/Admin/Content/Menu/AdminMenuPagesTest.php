<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests des pages rattachées par PATCH /admin/menus/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Menu;

use App\Api\V2\Resource\Admin\Content\Menu\AdminMenu;
use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\Content\Page\PageDraft;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Content\Page\PageValidationStatus;
use App\Enum\Admin\System\Options\OptionSystem;
use App\Service\Admin\System\OptionSystemService;

class AdminMenuPagesTest extends AdminMenuTestCase
{
    /**
     * Rattacher une page qui affiche un autre menu de la position la retire de cet autre menu (movedPages, journal),
     * sans toucher aux menus des autres positions ; détacher la retire du menu
     * @return void
     */
    public function testAttachAndDetach(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $other = $this->createNamedMenu($user, 'Ancien');
        $footer = $this->createNamedMenu($user, 'Pied', [
            'position' => MenuPosition::POSITION_FOOTER->value,
            'type' => MenuType::FOOTER_COLONNES->value,
        ]);
        $home = $this->createTitledPage($user, 'Accueil');
        $contact = $this->createTitledPage($user, 'Contact', ['status' => PageStatus::DRAFT->value]);
        $this->createPageMenu($home, $other);
        $this->createPageMenu($home, $footer);
        $path = '/admin/menus/' . $menu->getId();

        $response = $this->requestV2(
            'PATCH',
            $path,
            body: ['pages' => [$this->pageIri($home), $this->pageIri($contact)]],
            headers: $headers,
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminMenu::class);
        $content = $this->decode($response);
        $this->assertSame([$home->getId(), $contact->getId()], array_column($content['pages'], 'id'));
        $this->assertSame(
            [
                [
                    '@type' => 'AdminMenuMovedPage',
                    'id' => $home->getId(),
                    'title' => 'Accueil',
                    'menu' => [
                        '@type' => 'AdminPageMenu',
                        'id' => $other->getId(),
                        'name' => 'Ancien',
                        'position' => 'header',
                    ],
                ],
            ],
            $content['movedPages'],
        );
        $this->assertSame([$menu->getId(), $footer->getId()], $this->menuIds($home->getId()));
        $this->assertSame(
            [
                ['update', 'AdminMenu', (string) $other->getId(), 'Ancien'],
                ['update', 'AdminMenu', (string) $menu->getId(), 'Principal'],
            ],
            $this->logs(),
        );

        $content = $this->decode(
            $this->requestV2('PATCH', $path, body: ['pages' => [$this->pageIri($contact)]], headers: $headers),
        );
        $this->assertSame([$contact->getId()], array_column($content['pages'], 'id'));
        $this->assertSame([], $content['movedPages']);
        $this->assertSame([$footer->getId()], $this->menuIds($home->getId()));
        $this->assertArrayNotHasKey('movedPages', $this->decode($this->requestV2('GET', $path, headers: $headers)));

        $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['pages' => ['/api/v2/admin/pages/999999']], headers: $headers),
            404,
        );
    }

    /**
     * Changer la position du menu retire ses pages des autres menus de la nouvelle position
     * @return void
     */
    public function testPositionChange(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $footer = $this->createNamedMenu($user, 'Pied', [
            'position' => MenuPosition::POSITION_FOOTER->value,
            'type' => MenuType::FOOTER_COLONNES->value,
        ]);
        $home = $this->createTitledPage($user, 'Accueil');
        $this->createPageMenu($home, $menu);
        $this->createPageMenu($home, $footer);

        $content = $this->decode(
            $this->requestV2(
                'PATCH',
                '/admin/menus/' . $menu->getId(),
                body: ['position' => 'footer', 'type' => 'footer_colonnes'],
                headers: $headers,
            ),
        );
        $this->assertSame([$home->getId()], array_column($content['movedPages'], 'id'));
        $this->assertSame('footer', $content['movedPages'][0]['menu']['position']);
        $this->assertSame([$menu->getId()], $this->menuIds($home->getId()));
    }

    /**
     * Un menu désactivé ne reçoit pas de nouvelle page, ses pages se détachent
     * @return void
     */
    public function testDisabledMenu(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal', ['disabled' => true]);
        $home = $this->createTitledPage($user, 'Accueil');
        $contact = $this->createTitledPage($user, 'Contact');
        $this->createPageMenu($home, $menu);
        $path = '/admin/menus/' . $menu->getId();

        $content = $this->assertProblem(
            $this->requestV2(
                'PATCH',
                $path,
                body: ['pages' => [$this->pageIri($home), $this->pageIri($contact)]],
                headers: $headers,
            ),
            409,
        );
        $this->assertSame($this->translator->trans('menu.error.disabled_new_page', domain: 'menu'), $content['detail']);
        $this->assertProblem(
            $this->requestV2(
                'PATCH',
                $path,
                body: ['disabled' => true, 'pages' => [$this->pageIri($contact)]],
                headers: $headers,
            ),
            409,
        );

        $response = $this->requestV2('PATCH', $path, body: ['pages' => []], headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSame([], $this->menuIds($home->getId()));
    }

    /**
     * Rattacher ou détacher une page que l'utilisateur ne peut pas modifier : 403 ; la garder telle quelle est
     * accepté
     * @return void
     */
    public function testPageRights(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $foreign = $this->createTitledPage($this->createUserContributeur(), 'Étrangère');
        $attached = $this->createTitledPage($this->createUserContributeur(), 'Rattachée');
        $this->createPageMenu($attached, $menu);
        $path = '/admin/menus/' . $menu->getId();

        $content = $this->assertProblem(
            $this->requestV2(
                'PATCH',
                $path,
                body: ['pages' => [$this->pageIri($attached), $this->pageIri($foreign)]],
                headers: $headers,
            ),
            403,
        );
        $this->assertSame(
            $this->translator->trans('menu.error.page_forbidden', ['title' => 'Étrangère'], 'menu'),
            $content['detail'],
        );
        $this->assertProblem($this->requestV2('PATCH', $path, body: ['pages' => []], headers: $headers), 403);

        $response = $this->requestV2(
            'PATCH',
            $path,
            body: ['name' => 'Haut', 'pages' => [$this->pageIri($attached)]],
            headers: $headers,
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertSame([$menu->getId()], $this->menuIds($attached->getId()));
    }

    /**
     * Page en ligne avec la validation active, en attente ou archivée : 409 pour un contributeur, accepté pour un
     * administrateur ; une page en brouillon se rattache
     * @return void
     */
    public function testPageState(): void
    {
        $this->container->get(OptionSystemService::class)->saveValueByKee(OptionSystem::OS_PAGE_VALIDATION->value, '1');
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $path = '/admin/menus/' . $menu->getId();
        $pages = [
            'menu.error.page_validation' => $this->createTitledPage($user, 'En ligne'),
            'menu.error.page_pending' => $this->createTitledPage($user, 'En attente', [
                'status' => PageStatus::DRAFT->value,
                'validationStatus' => PageValidationStatus::PENDING->value,
            ]),
            'menu.error.page_archived' => $this->createTitledPage($user, 'Archivée', [
                'status' => PageStatus::ARCHIVED->value,
            ]),
        ];
        $draft = $this->createTitledPage($user, 'Brouillon', ['status' => PageStatus::DRAFT->value]);

        foreach ($pages as $key => $page) {
            $content = $this->assertProblem(
                $this->requestV2('PATCH', $path, body: ['pages' => [$this->pageIri($page)]], headers: $headers),
                409,
            );
            $title = $this->reload(Page::class, $page->getId())->getPageTranslations()->first()->getTitre();
            $this->assertSame($this->translator->trans($key, ['title' => $title], 'menu'), $content['detail']);
        }

        $response = $this->requestV2('PATCH', $path, body: ['pages' => [$this->pageIri($draft)]], headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());

        $iris = array_map(fn(Page $page) => $this->pageIri($page), array_values($pages));
        $response = $this->requestV2('PATCH', $path, body: ['pages' => $iris], headers: $this->adminHeaders());
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertCount(3, $this->decode($response)['pages']);

        $locks = fn(array $headers) => array_column(
            $this->decode($this->requestV2('GET', $path, headers: $headers))['pages'],
            'menuLock',
            'title',
        );
        $this->assertEquals(
            ['En ligne' => 'validation', 'En attente' => 'pending', 'Archivée' => 'archived'],
            $locks($headers),
        );
        $this->assertSame([null], array_values(array_unique($locks($this->adminHeaders()))));
    }

    /**
     * Le brouillon d'une page publiée suit le rattachement, le détachement et le changement de position ; un
     * brouillon qui n'affiche pas le menu le garde absent
     * @return void
     */
    public function testDraftMenus(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $other = $this->createNamedMenu($user, 'Ancien');
        $footer = $this->createNamedMenu($user, 'Pied', [
            'position' => MenuPosition::POSITION_FOOTER->value,
            'type' => MenuType::FOOTER_COLONNES->value,
        ]);
        $home = $this->createTitledPage($user, 'Accueil');
        $kept = $this->createTitledPage($user, 'Contact');
        $this->createPageMenu($home, $other);
        $this->createPageMenu($kept, $menu);
        $homeDraft = $this->createPageDraft($home, [(int) $other->getId(), (int) $footer->getId()]);
        $keptDraft = $this->createPageDraft($kept, [(int) $footer->getId()]);
        $path = '/admin/menus/' . $menu->getId();

        $this->requestV2(
            'PATCH',
            $path,
            body: ['pages' => [$this->pageIri($home), $this->pageIri($kept)]],
            headers: $headers,
        );
        $this->assertSame([$footer->getId(), $menu->getId()], $this->draftMenus($homeDraft->getId()));
        $this->assertSame([$footer->getId()], $this->draftMenus($keptDraft->getId()));

        $this->requestV2(
            'PATCH',
            $path,
            body: ['position' => 'footer', 'type' => 'footer_colonnes'],
            headers: $headers,
        );
        $this->assertSame([$menu->getId()], $this->draftMenus($homeDraft->getId()));
        $this->assertSame([$footer->getId()], $this->draftMenus($keptDraft->getId()));

        $this->requestV2('PATCH', $path, body: ['pages' => [$this->pageIri($kept)]], headers: $headers);
        $this->assertSame([], $this->draftMenus($homeDraft->getId()));
    }

    /**
     * @param Page $page
     * @return string
     */
    private function pageIri(Page $page): string
    {
        return '/api/v2/admin/pages/' . $page->getId();
    }

    /**
     * Ids triés des menus affichés par la page, relus en base
     * @param int|null $pageId
     * @return int[]
     */
    private function menuIds(?int $pageId): array
    {
        $ids = array_map(
            fn(Menu $menu) => (int) $menu->getId(),
            $this->reload(Page::class, $pageId)->getMenus()->toArray(),
        );
        sort($ids);
        return $ids;
    }

    /**
     * Menus du brouillon, relus en base
     * @param int|null $draftId
     * @return int[]
     */
    private function draftMenus(?int $draftId): array
    {
        return $this->reload(PageDraft::class, $draftId)->getData()['menus'];
    }
}
