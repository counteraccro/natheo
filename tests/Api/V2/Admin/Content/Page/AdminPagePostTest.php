<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de POST /admin/pages
 */

namespace App\Tests\Api\V2\Admin\Content\Page;

use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Entity\Admin\Content\Page\Page;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use App\Enum\Admin\Content\Page\PageStatistics;
use Symfony\Component\HttpFoundation\Response;

class AdminPagePostTest extends AdminPageTestCase
{
    /**
     * Page créée en brouillon au nom de l'utilisateur, blocs de chaque type, tags, menus, métas préremplies
     * @return void
     */
    public function testCreate(): void
    {
        $headers = $this->contributorHeaders($user);
        $faq = $this->createFaq(null, ['disabled' => false]);
        $this->createFaqTranslation($faq, ['locale' => 'fr', 'title' => 'Questions']);
        $tag = $this->createTag(null, ['disabled' => false]);
        $this->createTagTranslation($tag, ['locale' => 'fr', 'label' => 'Actu']);
        $menu = $this->createMenu(null, ['name' => 'Haut', 'disabled' => false]);

        $body = $this->pageBody('Bienvenue', [
            'render' => 'one_two_block',
            'category' => 'blog',
            'headerImage' => '/assets/medias/entete.webp',
            'comments' => ['open' => false, 'rule' => 'validate'],
            'blocks' => [
                ['slot' => 3, 'type' => 'listing', 'content' => ['category' => 'article']],
                [
                    'slot' => 1,
                    'type' => 'text',
                    'content' => [
                        'translations' => [
                            ['locale' => 'fr', 'text' => '# Bonjour'],
                            ['locale' => 'en', 'text' => '# Hello'],
                        ],
                    ],
                ],
                ['slot' => 2, 'type' => 'faq', 'content' => ['faq' => '/api/v2/admin/faqs/' . $faq->getId()]],
            ],
            'tags' => ['/api/v2/admin/tags/' . $tag->getId()],
            'menus' => ['/api/v2/admin/menus/' . $menu->getId()],
        ]);
        $body['translations'][0]['metas'] = ['description' => 'Accueil du site', 'keywords' => 'accueil'];

        $response = $this->requestV2('POST', '/admin/pages', body: $body, headers: $headers);
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertMatchesResourceItemJsonSchema(AdminPage::class);
        $item = $this->decode($response);

        $this->assertSame(
            ['draft', false, false, 'blog', 'one_two_block', '/assets/medias/entete.webp', $user->getId()],
            [
                $item['status'],
                $item['disabled'],
                $item['landingPage'],
                $item['category'],
                $item['render'],
                $item['headerImage'],
                $item['author']['id'],
            ],
        );
        $this->assertSame(['open' => false, 'rule' => 'validate'], array_diff_key($item['comments'], ['@type' => 0]));
        $this->assertSame(
            ['Bienvenue fr', 'bienvenue-fr'],
            [$item['translations'][0]['title'], $item['translations'][0]['slug']],
        );
        $metas = $item['translations'][0]['metas'];
        $this->assertSame(['Accueil du site', 'accueil'], [$metas['description'], $metas['keywords']]);
        $this->assertNotSame('', $metas['author']);
        $this->assertStringEndsWith(date('Y'), $metas['copyright']);
        $this->assertNotSame('', $item['translations'][2]['metas']['copyright']);

        $this->assertSame([1, 2, 3], array_column($item['blocks'], 'slot'));
        $this->assertSame(['text', 'faq', 'listing'], array_column($item['blocks'], 'type'));
        $this->assertSame(
            ['# Bonjour', '# Hello', ''],
            array_column($item['blocks'][0]['content']['translations'], 'text'),
        );
        $this->assertSame('Questions', $item['blocks'][1]['content']['faq']['title']);
        $this->assertSame('article', $item['blocks'][2]['content']['category']);
        $this->assertSame([$tag->getId()], array_column($item['tags'], 'id'));
        $this->assertSame([$menu->getId()], array_column($item['menus'], 'id'));

        $page = $this->reload(Page::class, $item['id']);
        $this->assertSame('0', $page?->getPageStatistiqueByKey(PageStatistics::NB_READ->value)?->getValue());
        $this->assertSame([['create', 'AdminPage', (string) $item['id'], 'Bienvenue fr']], $this->logs());
    }

    /**
     * Langue inconnue ou répétée, dans les traductions de la page et dans un bloc de texte
     * @return void
     */
    public function testLocales(): void
    {
        $body = $this->pageBody('Test', [
            'blocks' => [
                [
                    'slot' => 1,
                    'type' => 'text',
                    'content' => [
                        'translations' => [
                            ['locale' => 'de', 'text' => 'Hallo'],
                            ['locale' => 'fr', 'text' => 'Bonjour'],
                            ['locale' => 'fr', 'text' => 'Doublon'],
                        ],
                    ],
                ],
            ],
        ]);
        $translations = $body['translations'];
        $body['translations'] = [
            [...$translations[0], 'locale' => 'de', 'title' => ' '],
            [...$translations[0], 'title' => ' '],
            [...$translations[0], 'title' => ' '],
            $translations[1],
            $translations[2],
        ];

        $content = $this->assertProblem($this->post($body, $this->contributorHeaders()), 422);
        $unknown = $this->translator->trans('page.error.locale', ['locale' => 'de'], 'page');
        $duplicate = $this->translator->trans('page.error.locale_duplicate', ['locale' => 'fr'], 'page');
        $this->assertSame(
            [
                'translations[0].locale' => $unknown,
                'translations[1].title' => $this->translator->trans('page.error.title_blank', domain: 'page'),
                'translations[2].locale' => $duplicate,
                'blocks[0].content.translations[0].locale' => $unknown,
                'blocks[0].content.translations[2].locale' => $duplicate,
            ],
            array_column($content['violations'], 'message', 'propertyPath'),
        );
    }

    /**
     * Champs requis, traductions manquantes, slug hors format ou déjà pris, emplacements et contenus des blocs
     * @return void
     */
    public function testValidation(): void
    {
        $headers = $this->contributorHeaders();
        $this->createTitledPage(null, 'Prise');

        $paths = $this->violations($this->post([], $headers));
        $this->assertContains('category', $paths);
        $this->assertContains('render', $paths);
        $this->assertContains('translations', $paths);

        $body = $this->pageBody('Test');
        $body['translations'][0]['title'] = '  ';
        $body['translations'][1]['slug'] = 'Pas Un Slug';
        $body['translations'][2]['slug'] = 'PRISE-ES';
        $body['translations'][2]['metas'] = ['description' => str_repeat('a', 301)];
        $this->assertSame(
            [
                'translations[0].title',
                'translations[1].slug',
                'translations[2].metas.description',
                'translations[2].slug',
            ],
            $this->violations($this->post($body, $headers)),
        );

        $body = $this->pageBody('Test', [
            'render' => 'two_block',
            'headerImage' => 'javascript:alert(1)',
            'blocks' => [
                ['slot' => 3, 'type' => 'text', 'content' => ['translations' => []]],
                ['slot' => 1, 'type' => 'faq', 'content' => []],
                ['slot' => 1, 'type' => 'listing', 'content' => ['category' => 'inconnue']],
                ['id' => 999999, 'slot' => 2, 'type' => 'inconnu', 'content' => []],
            ],
        ]);
        $this->assertSame(
            [
                'blocks[0].slot',
                'blocks[1].content.faq',
                'blocks[2].content.category',
                'blocks[2].slot',
                'blocks[3].id',
                'blocks[3].type',
                'headerImage',
            ],
            $this->violations($this->post($body, $headers)),
        );

        $header = $this->createMenu(null, ['position' => MenuPosition::POSITION_HEADER->value, 'disabled' => false]);
        $other = $this->createMenu(null, ['position' => MenuPosition::POSITION_HEADER->value, 'disabled' => true]);
        $footer = $this->createMenu(null, [
            'position' => MenuPosition::POSITION_FOOTER->value,
            'type' => MenuType::FOOTER_1_ROW_CENTER->value,
            'disabled' => false,
        ]);
        $body = $this->pageBody('Test', [
            'menus' => [
                '/api/v2/admin/menus/' . $header->getId(),
                '/api/v2/admin/menus/' . $footer->getId(),
                '/api/v2/admin/menus/' . $other->getId(),
            ],
        ]);
        $content = $this->assertProblem($this->post($body, $headers), 422);
        $this->assertSame(['menus[2]', 'menus[2]'], array_column($content['violations'], 'propertyPath'));
        $this->assertSame([], $this->logs());
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, string> $headers
     * @return Response
     */
    private function post(array $body, array $headers): Response
    {
        return $this->requestV2('POST', '/admin/pages', body: $body, headers: $headers);
    }

    /**
     * Chemins des violations d'une réponse 422
     * @param Response $response
     * @return string[]
     */
    private function violations(Response $response): array
    {
        $content = $this->assertProblem($response, 422);
        $paths = array_column($content['violations'], 'propertyPath');
        sort($paths);
        return $paths;
    }
}
