<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de POST /admin/menu_elements
 */

namespace App\Tests\Api\V2\Admin\Content\Menu;

use App\Api\V2\Resource\Admin\Content\Menu\AdminMenuElement;
use App\Entity\Admin\Content\Menu\Menu;

class AdminMenuElementPostTest extends AdminMenuTestCase
{
    /**
     * Élément vers une page, sans lien ou vers un lien externe, en dernière position de son parent ; la date du menu
     * change, pas sa version
     * @return void
     */
    public function testPost(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal', ['updateAt' => new \DateTimeImmutable('2020-01-01')]);
        $page = $this->createTitledPage($user, 'Accueil');
        $menuPath = '/admin/menus/' . $menu->getId();
        $etag = $this->requestV2('GET', $menuPath, headers: $headers)->headers->get('ETag');

        $response = $this->requestV2(
            'POST',
            '/admin/menu_elements',
            body: [
                'menu' => '/api/v2' . $menuPath,
                'page' => '/api/v2/admin/pages/' . $page->getId(),
                'target' => '_blank',
                'translations' => $this->elementTranslations('Accueil', '/ignore'),
            ],
            headers: $headers,
        );
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminMenuElement::class);
        $home = $this->decode($response);
        $this->assertSame(
            [1, null, '_blank', 'Accueil', 'page', $page->getId(), [null, null, null]],
            [
                $home['position'],
                $home['parent'],
                $home['target'],
                $home['label'],
                $home['link'],
                $home['page']['id'],
                array_column($home['translations'], 'url'),
            ],
        );

        $child = $this->decode(
            $this->requestV2(
                'POST',
                '/admin/menu_elements',
                body: [
                    'menu' => '/api/v2' . $menuPath,
                    'parent' => $home['@id'],
                    'link' => 'none',
                    'page' => '/api/v2/admin/pages/' . $page->getId(),
                    'translations' => $this->elementTranslations('Services', '/ignore'),
                ],
                headers: $headers,
            ),
        );
        $this->assertSame(
            [1, $home['@id'], 'none', null, [null, null, null]],
            [
                $child['position'],
                $child['parent'],
                $child['link'],
                $child['page'],
                array_column($child['translations'], 'url'),
            ],
        );

        $second = $this->decode(
            $this->requestV2(
                'POST',
                '/admin/menu_elements',
                body: ['menu' => '/api/v2' . $menuPath, 'translations' => $this->elementTranslations('Blog', '/blog')],
                headers: $headers,
            ),
        );
        $this->assertSame([2, 'url'], [$second['position'], $second['link']]);

        $this->assertNotSame('2020-01-01', $this->reload(Menu::class, $menu->getId())->getUpdateAt()->format('Y-m-d'));
        $this->assertSame($etag, $this->requestV2('GET', $menuPath, headers: $headers)->headers->get('ETag'));
        $this->assertSame(
            [
                ['create', 'AdminMenuElement', (string) $home['id'], 'Accueil'],
                ['create', 'AdminMenuElement', (string) $child['id'], 'Services'],
                ['create', 'AdminMenuElement', (string) $second['id'], 'Blog'],
            ],
            $this->logs(),
        );
    }

    /**
     * Langue manquante, libellé vide, lien externe absent ou refusé (« # » compris), page absente, destination,
     * parent d'un autre menu ou cible inconnus
     * @return void
     */
    public function testValidation(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $otherElement = $this->createLabelledElement($this->createNamedMenu($user, 'Autre'), 'Ailleurs', 1);
        $base = ['menu' => '/api/v2/admin/menus/' . $menu->getId()];
        $cases = [
            'translations' => ['translations' => [['locale' => 'fr', 'label' => 'Seul', 'url' => '/seul']]],
            'translations[1].label' => [
                'translations' => [
                    ['locale' => 'fr', 'label' => 'A', 'url' => '/a'],
                    ['locale' => 'en', 'label' => ' ', 'url' => '/a'],
                    ['locale' => 'es', 'label' => 'A', 'url' => '/a'],
                ],
            ],
            'translations[0].url' => ['translations' => $this->elementTranslations('A', 'javascript:alert(1)')],
            'translations[2].url' => ['translations' => $this->elementTranslations('A', '#')],
            'page' => ['link' => 'page', 'translations' => $this->elementTranslations('A', '/a')],
            'link' => ['link' => 'title', 'translations' => $this->elementTranslations('A', '/a')],
            'parent' => [
                'parent' => '/api/v2/admin/menu_elements/' . $otherElement->getId(),
                'translations' => $this->elementTranslations('A', '/a'),
            ],
            'target' => ['target' => '_top', 'translations' => $this->elementTranslations('A', '/a')],
        ];
        foreach ($cases as $path => $body) {
            $content = $this->assertProblem(
                $this->requestV2('POST', '/admin/menu_elements', body: [...$base, ...$body], headers: $headers),
                422,
            );
            $this->assertContains($path, array_column($content['violations'], 'propertyPath'), $path);
        }

        $translations = $this->elementTranslations('A', '/a');
        unset($translations[1]['url']);
        $content = $this->assertProblem(
            $this->requestV2(
                'POST',
                '/admin/menu_elements',
                body: [...$base, 'translations' => array_values($translations)],
                headers: $headers,
            ),
            422,
        );
        $this->assertSame(
            $this->translator->trans('menu.error.url_required', ['locales' => 'en'], 'menu'),
            $content['violations'][0]['message'],
        );
    }

    /**
     * Langue inconnue ou répétée, à sa place parmi les autres erreurs
     * @return void
     */
    public function testLocales(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');

        $content = $this->assertProblem(
            $this->requestV2(
                'POST',
                '/admin/menu_elements',
                body: [
                    'menu' => '/api/v2/admin/menus/' . $menu->getId(),
                    'translations' => [
                        ['locale' => 'de', 'label' => ' ', 'url' => '/a'],
                        ['locale' => 'fr', 'label' => ' ', 'url' => '/a'],
                        ['locale' => 'fr', 'label' => ' ', 'url' => '/a'],
                        ['locale' => 'en', 'label' => 'A', 'url' => '/a'],
                        ['locale' => 'es', 'label' => 'A', 'url' => '/a'],
                    ],
                ],
                headers: $headers,
            ),
            422,
        );
        $this->assertSame(
            [
                'translations[0].locale' => $this->translator->trans('menu.error.locale', ['locale' => 'de'], 'menu'),
                'translations[1].label' => $this->translator->trans('menu.error.label_blank', domain: 'menu'),
                'translations[2].locale' => $this->translator->trans(
                    'menu.error.locale_duplicate',
                    ['locale' => 'fr'],
                    'menu',
                ),
            ],
            array_column($content['violations'], 'message', 'propertyPath'),
        );
    }

    /**
     * Menu d'un autre contributeur : 403 ; menu inconnu : 404
     * @return void
     */
    public function testRights(): void
    {
        $headers = $this->contributorHeaders();
        $other = $this->createNamedMenu($this->createUserContributeur(), 'Autre');
        $body = ['translations' => $this->elementTranslations('A', '/a')];

        $this->assertProblem(
            $this->requestV2(
                'POST',
                '/admin/menu_elements',
                body: ['menu' => '/api/v2/admin/menus/' . $other->getId(), ...$body],
                headers: $headers,
            ),
            403,
        );
        $this->assertProblem(
            $this->requestV2(
                'POST',
                '/admin/menu_elements',
                body: ['menu' => '/api/v2/admin/menus/999999', ...$body],
                headers: $headers,
            ),
            404,
        );
    }
}
