<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.2
 * Test du menu construit pour l'utilisateur courant et de son rendu dans la sidebar
 */

namespace App\Tests\Service\Admin\Module;

use App\Entity\Admin\System\User;
use App\Service\Admin\Module\AdminMenuBuilder;
use App\Service\Admin\Module\AdminMenuNode;
use App\Service\Admin\Module\AdminMenuRegistry;
use App\Service\Admin\Module\AdminModuleInterface;
use App\Service\Admin\Module\AdminModuleRegistry;
use App\Service\Admin\Module\ModuleActivationService;
use App\Tests\AppWebTestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

class AdminMenuBuilderTest extends AppWebTestCase
{
    use AdminModuleTestTrait;

    /**
     * Une entrée exige le rôle de son module et le sien, un dossier sans entrée visible est retiré
     * @return void
     */
    public function testRoles(): void
    {
        $builder = $this->createBuilder($this->createUserContributeur());

        $this->assertSame(['content'], $this->ids($builder->getTree()));
        $this->assertSame(['page', 'tag'], $this->ids($builder->getTree()[0]->children));
        $this->assertSame(['page_index'], $this->ids($builder->getTree()[0]->children[0]->children));
        $this->assertTrue($builder->isModuleVisible('page'));
        $this->assertFalse($builder->isModuleVisible('token'));
        $this->assertFalse($builder->isModuleVisible('inconnu'));
    }

    /**
     * Arbre sur trois niveaux, rangé par position puis par identifiant, avec une entrée qui a un lien et des enfants
     * @return void
     */
    public function testTreeOrder(): void
    {
        $builder = $this->createBuilder($this->createUserSuperAdmin());

        $this->assertSame(['content', 'system'], $this->ids($builder->getTree()));
        $system = $builder->getTree()[1];
        $this->assertSame(['token'], $this->ids($system->children));
        $this->assertSame(['token_back', 'token_public', 'token_new'], $this->ids($system->children[0]->children));
        $this->assertSame(['page', 'tag'], $this->ids($builder->getTree()[0]->children));
        $tag = $builder->getTree()[0]->children[1];
        $this->assertNotNull($tag->url);
        $this->assertSame(['tag_stats'], $this->ids($tag->children));
        $this->assertSame(
            ['page_new', 'token_new'],
            array_map(fn(AdminMenuNode $node) => $node->item->id, $builder->getShortcuts()),
        );
        $this->assertSame(
            ['page', 'tag', 'token'],
            array_map(fn($module) => $module->id, $builder->getVisibleModules()),
        );
    }

    /**
     * Un module désactivé disparaît du menu, des raccourcis et des modules visibles
     * @return void
     */
    public function testDisabledModule(): void
    {
        $this->container->get(ModuleActivationService::class)->setModuleDisabled('page', true);
        $builder = $this->createBuilder($this->createUserSuperAdmin());

        $this->assertSame(['tag'], $this->ids($builder->getTree()[0]->children));
        $this->assertSame(
            ['token_new'],
            array_map(fn(AdminMenuNode $node) => $node->item->id, $builder->getShortcuts()),
        );
        $this->assertFalse($builder->isModuleVisible('page'));
        $this->assertSame(['tag', 'token'], array_map(fn($module) => $module->id, $builder->getVisibleModules()));
    }

    /**
     * Une entrée dont l'opération est désactivée disparaît du menu et des raccourcis, son module restant visible
     * @return void
     */
    public function testDisabledOperation(): void
    {
        $probe = fn() => $this->createTestModule(
            'probe',
            items: [
                $this->createTestMenuItem('probe', 'content', 30, 'admin_markdown_load-datas'),
                $this->createTestMenuItem('probe_new', 'probe', 10, 'admin_markdown_load-datas', [
                    'shortcut' => true,
                    'operation' => 'admin_probe_post',
                ]),
            ],
        );
        $shortcuts = fn(AdminMenuBuilder $builder) => array_map(
            fn(AdminMenuNode $node) => $node->item->id,
            $builder->getShortcuts(),
        );
        $this->assertContains('probe_new', $shortcuts($this->createBuilder($this->createUserSuperAdmin(), [$probe()])));

        $this->container->get(ModuleActivationService::class)->setOperationDisabled('admin_probe_post', true);
        $builder = $this->createBuilder($this->createUserSuperAdmin(), [$probe()]);

        $this->assertNotContains('probe_new', $shortcuts($builder));
        $this->assertNotContains(
            'probe_new',
            array_map(fn(AdminMenuNode $node) => $node->item->id, $builder->getFlatList()),
        );
        $this->assertTrue($builder->isModuleVisible('probe'));
    }

    /**
     * Une entrée masquée n'est pas affichée mais reste un raccourci
     * @return void
     */
    public function testHiddenItem(): void
    {
        $builder = $this->createBuilder($this->createUserSuperAdmin());
        $hidden = array_values(
            array_filter($builder->getFlatList(), fn(AdminMenuNode $node) => $node->item->id === 'token_new'),
        );

        $this->assertFalse($hidden[0]->isDisplayed());
        $this->assertContains('token_new', array_map(fn($node) => $node->item->id, $builder->getShortcuts()));
    }

    /**
     * Liste de l'API : entrées du menu, puis raccourcis hors du menu avec leurs parents, marqués hors menu
     * @return void
     */
    public function testListedNodes(): void
    {
        $builder = $this->createBuilder($this->createUserSuperAdmin(), [
            $this->createTestModule(
                'archive',
                items: [
                    $this->createTestMenuItem('archive', 'content', 30, options: ['hidden' => true]),
                    $this->createTestMenuItem('archive_new', 'archive', 10, 'front_no_local', ['shortcut' => true]),
                ],
            ),
        ]);

        $inMenu = [];
        foreach ($builder->getListedNodes() as $node) {
            $inMenu[$node->item->id] = $node->inMenu;
        }
        $this->assertSame(
            [
                'content' => true,
                'page' => true,
                'page_index' => true,
                'page_new' => true,
                'tag' => true,
                'tag_stats' => true,
                'archive' => false,
                'archive_new' => false,
                'system' => true,
                'token' => true,
                'token_back' => true,
                'token_public' => true,
                'token_new' => false,
            ],
            $inMenu,
        );
    }

    /**
     * Une entrée de l'application mène à son écran sous /admin/<langue>/, requête comprise, dans l'arbre et le bouton
     * « Nouveau »
     * @return void
     */
    public function testAppRouteItem(): void
    {
        $builder = $this->createBuilder($this->createUserSuperAdmin(), [
            $this->createTestModule(
                'faq',
                items: [
                    $this->createTestMenuItem(
                        'faq',
                        'content',
                        30,
                        options: ['route' => 'faq_index', 'path' => 'faqs'],
                    ),
                    $this->createTestMenuItem(
                        'faq_new',
                        'faq',
                        10,
                        options: [
                            'route' => 'faq_new',
                            'path' => 'faqs/new',
                            'shortcut' => true,
                        ],
                    ),
                    $this->createTestMenuItem(
                        'faq_disabled',
                        'faq',
                        20,
                        options: ['route' => 'faq_index', 'path' => 'faqs?status=disabled'],
                    ),
                ],
            ),
        ]);

        $faq = array_values(
            array_filter($builder->getFlatList(), fn(AdminMenuNode $node) => $node->item->id === 'faq'),
        );
        $this->assertSame('/admin/fr/faqs', $faq[0]->url);
        $this->assertContains(
            '/admin/fr/faqs/new',
            array_map(fn(AdminMenuNode $node) => $node->url, $builder->getShortcuts()),
        );
        $this->assertContains(
            '/admin/fr/faqs?status=disabled',
            array_map(fn(AdminMenuNode $node) => $node->url, $builder->getFlatList()),
        );
    }

    /**
     * Menu de test : contenus (pages, tags avec statistiques), système (tokens sur trois niveaux)
     * @param User $user utilisateur connecté
     * @param AdminModuleInterface[] $extraModules modules ajoutés au menu de test
     * @return AdminMenuBuilder
     */
    private function createBuilder(User $user, array $extraModules = []): AdminMenuBuilder
    {
        $this->container
            ->get('security.token_storage')
            ->setToken(new UsernamePasswordToken($user, 'admin', $user->getRoles()));

        $modules = new AdminModuleRegistry([
            $this->createTestModule(
                'page',
                items: [
                    $this->createTestMenuItem('page', 'content', 10),
                    $this->createTestMenuItem('page_index', 'page', 10, 'admin_markdown_load-datas'),
                    $this->createTestMenuItem('page_new', 'page', 20, 'admin_markdown_internal_links', [
                        'role' => 'ROLE_ADMIN',
                        'shortcut' => true,
                    ]),
                ],
            ),
            $this->createTestModule(
                'tag',
                items: [
                    $this->createTestMenuItem('tag', 'content', 10, 'admin_app_token'),
                    $this->createTestMenuItem('tag_stats', 'tag', 10, 'front_no_local'),
                ],
                badges: ['tag' => 4, 'page' => 2, 'tag_stats' => 0],
            ),
            $this->createTestModule('token', 'ROLE_SUPER_ADMIN', [
                $this->createTestMenuItem('token', 'system', 10),
                $this->createTestMenuItem('token_public', 'token', 10, 'front_sitemap', [
                    'routeParameters' => ['scope' => 'public'],
                ]),
                $this->createTestMenuItem('token_back', 'token', 10, 'front_sitemap', [
                    'routeParameters' => ['scope' => 'back_office'],
                ]),
                $this->createTestMenuItem('token_new', 'token', 30, 'auth_reset_password_user', [
                    'hidden' => true,
                    'shortcut' => true,
                ]),
            ]),
            ...$extraModules,
        ]);
        $menus = [
            $this->createTestMenu([
                $this->createTestMenuItem('system', null, 20),
                $this->createTestMenuItem('content', null, 10),
                $this->createTestMenuItem('empty', null, 30),
            ]),
        ];

        return new AdminMenuBuilder(
            new AdminMenuRegistry($modules, $menus),
            $modules,
            $this->container->get(Security::class),
            $this->translator,
            $this->router,
            $this->container->get(ModuleActivationService::class),
        );
    }

    /**
     * @param AdminMenuNode[] $nodes
     * @return string[]
     */
    private function ids(array $nodes): array
    {
        return array_values(array_map(fn(AdminMenuNode $node) => $node->item->id, $nodes));
    }
}
