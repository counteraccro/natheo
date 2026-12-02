<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de PATCH /admin/menu_elements/{id}
 */

namespace App\Tests\Api\V2\Admin\Content\Menu;

use App\Api\V2\Resource\Admin\Content\Menu\AdminMenuElement;
use App\Entity\Admin\Content\Menu\Menu;
use App\Entity\Admin\Content\Menu\MenuElement;

class AdminMenuElementPatchTest extends AdminMenuTestCase
{
    /**
     * Libellé d'une langue seule ; passer d'une page à un lien externe exige le lien de chaque langue, revenir à
     * une page vide les liens ; sans lien, l'élément n'a ni page ni lien ; le masquage ne touche pas les
     * sous-éléments
     * @return void
     */
    public function testPatch(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $page = $this->createTitledPage($user, 'Accueil');
        $element = $this->createLabelledElement($menu, 'Accueil', 1, page: $page);
        $child = $this->createLabelledElement($menu, 'Enfant', 1, $element);
        $path = '/admin/menu_elements/' . $element->getId();
        $id = (string) $element->getId();

        $response = $this->requestV2(
            'PATCH',
            $path,
            body: ['translations' => [['locale' => 'en', 'label' => 'Home']]],
            headers: $headers,
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminMenuElement::class);
        $this->assertSame(
            ['Accueil', 'Home', 'Accueil es'],
            array_column($this->decode($response)['translations'], 'label'),
        );

        $content = $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['page' => null], headers: $headers),
            422,
        );
        $this->assertSame('translations', $content['violations'][0]['propertyPath']);
        $content = $this->decode(
            $this->requestV2(
                'PATCH',
                $path,
                body: ['page' => null, 'translations' => $this->elementTranslations('Accueil', '/accueil')],
                headers: $headers,
            ),
        );
        $this->assertSame(
            [null, ['/accueil', '/accueil', '/accueil']],
            [$content['page'], array_column($content['translations'], 'url')],
        );

        $content = $this->decode(
            $this->requestV2(
                'PATCH',
                $path,
                body: ['page' => '/api/v2/admin/pages/' . $page->getId()],
                headers: $headers,
            ),
        );
        $this->assertSame($page->getId(), $content['page']['id']);
        $this->assertNull(
            $this->reload(MenuElement::class, $element->getId())
                ->getMenuElementTranslations()
                ->first()
                ->getExternalLink(),
        );

        $content = $this->decode($this->requestV2('PATCH', $path, body: ['link' => 'none'], headers: $headers));
        $this->assertSame(['none', null], [$content['link'], $content['page']]);
        $content = $this->decode(
            $this->requestV2(
                'PATCH',
                $path,
                body: ['translations' => [['locale' => 'fr', 'label' => 'Rubrique']]],
                headers: $headers,
            ),
        );
        $this->assertSame(['none', 'Rubrique'], [$content['link'], $content['label']]);
        $content = $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['link' => 'url'], headers: $headers),
            422,
        );
        $this->assertSame('translations', $content['violations'][0]['propertyPath']);
        $content = $this->assertProblem(
            $this->requestV2('PATCH', $path, body: ['link' => 'page'], headers: $headers),
            422,
        );
        $this->assertSame('page', $content['violations'][0]['propertyPath']);
        $this->requestV2(
            'PATCH',
            $path,
            body: ['link' => 'page', 'page' => '/api/v2/admin/pages/' . $page->getId()],
            headers: $headers,
        );

        $this->requestV2('PATCH', $path, body: ['disabled' => true], headers: $headers);
        $this->assertTrue($this->reload(MenuElement::class, $element->getId())->isDisabled());
        $this->assertFalse($this->reload(MenuElement::class, $child->getId())->isDisabled());
        $this->assertSame(
            [
                ['update', 'AdminMenuElement', $id, 'Accueil'],
                ['update', 'AdminMenuElement', $id, 'Accueil'],
                ['update', 'AdminMenuElement', $id, 'Accueil'],
                ['update', 'AdminMenuElement', $id, 'Accueil'],
                ['update', 'AdminMenuElement', $id, 'Rubrique'],
                ['update', 'AdminMenuElement', $id, 'Rubrique'],
                ['disable', 'AdminMenuElement', $id, 'Rubrique'],
            ],
            $this->logs(),
        );
    }

    /**
     * Position parmi les éléments du même parent ; changer de parent renumérote les deux niveaux ; jamais sous
     * lui-même, sous un descendant ni dans un autre menu
     * @return void
     */
    public function testMove(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $a = $this->createLabelledElement($menu, 'A', 1);
        $b = $this->createLabelledElement($menu, 'B', 2);
        $c = $this->createLabelledElement($menu, 'C', 3);
        $a1 = $this->createLabelledElement($menu, 'A1', 1, $a);
        $a2 = $this->createLabelledElement($menu, 'A2', 2, $a);
        $other = $this->createLabelledElement($this->createNamedMenu($user, 'Autre'), 'X', 1);
        $iri = fn(MenuElement $element) => '/api/v2/admin/menu_elements/' . $element->getId();
        $patch = fn(MenuElement $element, array $body) => $this->requestV2(
            'PATCH',
            '/admin/menu_elements/' . $element->getId(),
            body: $body,
            headers: $headers,
        );

        $content = $this->decode($patch($a1, ['parent' => $iri($b)]));
        $this->assertSame([$iri($b), 1], [$content['parent'], $content['position']]);
        $this->assertSame(['A' => ['A2'], 'B' => ['A1'], 'C' => []], $this->tree($menu->getId()));

        $patch($c, ['position' => 1]);
        $this->assertSame(['C' => [], 'A' => ['A2'], 'B' => ['A1']], $this->tree($menu->getId()));

        $content = $this->decode($patch($a2, ['parent' => null]));
        $this->assertSame([null, 4], [$content['parent'], $content['position']]);
        $patch($b, ['parent' => $iri($a), 'position' => 1]);
        $this->assertSame(['C' => [], 'A' => ['B'], 'A2' => []], $this->tree($menu->getId()));

        foreach ([[$a, $a, 'parent_cycle'], [$a, $a1, 'parent_cycle'], [$a, $other, 'parent_other_menu']] as $case) {
            [$element, $parent, $key] = $case;
            $content = $this->assertProblem($patch($element, ['parent' => $iri($parent)]), 422);
            $this->assertSame(
                $this->translator->trans('menu.error.' . $key, domain: 'menu'),
                $content['violations'][0]['message'],
            );
        }
    }

    /**
     * If-Match périmé : 412 ; une écriture dans l'arbre ne change pas la version du menu ; un contributeur ne
     * modifie pas l'élément du menu d'un autre
     * @return void
     */
    public function testConcurrencyAndRights(): void
    {
        $headers = $this->contributorHeaders($user);
        $menu = $this->createNamedMenu($user, 'Principal');
        $element = $this->createLabelledElement($menu, 'Accueil', 1);
        $foreign = $this->createLabelledElement($this->createNamedMenu(null, 'Orphelin'), 'X', 1);
        $path = '/admin/menu_elements/' . $element->getId();
        $menuEtag = $this->requestV2('GET', '/admin/menus/' . $menu->getId(), headers: $headers)->headers->get('ETag');
        $etag = $this->requestV2('GET', $path, headers: $headers)->headers->get('ETag');

        $response = $this->requestV2(
            'PATCH',
            $path,
            body: ['target' => '_blank'],
            headers: ['HTTP_IF_MATCH' => $etag, ...$headers],
        );
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertProblem(
            $this->requestV2(
                'PATCH',
                $path,
                body: ['target' => '_self'],
                headers: ['HTTP_IF_MATCH' => $etag, ...$headers],
            ),
            412,
        );
        $this->assertSame(
            $menuEtag,
            $this->requestV2('GET', '/admin/menus/' . $menu->getId(), headers: $headers)->headers->get('ETag'),
        );

        $this->assertProblem(
            $this->requestV2(
                'PATCH',
                '/admin/menu_elements/' . $foreign->getId(),
                body: ['target' => '_blank'],
                headers: $headers,
            ),
            403,
        );
        $this->assertProblem(
            $this->requestV2('PATCH', '/admin/menu_elements/999999', body: ['target' => '_blank'], headers: $headers),
            404,
        );
    }

    /**
     * Arbre du menu relu en base : libellé français de chaque élément de premier niveau, avec ses sous-éléments
     * dans l'ordre
     * @param int|null $menuId
     * @return array<string, string[]>
     */
    private function tree(?int $menuId): array
    {
        $label = fn(MenuElement $element) => (string) $element->getMenuElementTranslationByLocale('fr')?->getTextLink();
        $tree = [];
        foreach ($this->reload(Menu::class, $menuId)->getMenuElements() as $element) {
            if ($element->getParent() === null) {
                $tree[$label($element)] = array_map($label, $element->getChildren()->toArray());
            }
        }
        return $tree;
    }
}
