<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET /admin/pages
 */

namespace App\Tests\Api\V2\Admin\Content\Page;

use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Entity\Admin\Content\Page\Page;
use App\Entity\Admin\System\User;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Content\Page\PageValidationStatus;
use App\Enum\Admin\Module\CoreModuleId;
use App\Service\Admin\Module\ModuleActivationService;
use App\Tests\Api\V2\AppApiV2TestCase;
use Doctrine\DBAL\Connection;

class AdminPageGetCollectionTest extends AppApiV2TestCase
{
    /**
     * Titre de la langue de contenu, état, traductions dans l'ordre des langues, menus et droits
     * @return void
     */
    public function testCollection(): void
    {
        $headers = $this->contributorHeaders($user);
        $mine = $this->createTitledPage($user, 'Accueil', [
            'category' => PageCategory::ARTICLE->value,
            'disabled' => false,
        ]);
        $other = $this->createTitledPage(null, 'Brouillon', [
            'status' => PageStatus::DRAFT->value,
            'validationStatus' => PageValidationStatus::PENDING->value,
            'disabled' => true,
        ]);
        $footer = $this->createMenu(null, [
            'name' => 'Pied',
            'position' => MenuPosition::POSITION_FOOTER->value,
            'type' => MenuType::FOOTER_1_ROW_CENTER->value,
        ]);
        $header = $this->createMenu(null, ['name' => 'Haut']);
        $this->createPageMenu($mine, $footer);
        $this->createPageMenu($mine, $header);

        $response = $this->requestV2('GET', '/admin/pages', headers: $headers);
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertMatchesResourceCollectionJsonSchema(AdminPage::class);
        $content = $this->decode($response);
        $this->assertSame(2, $content['totalItems']);
        $this->assertSame([$other->getId(), $mine->getId()], array_column($content['member'], 'id'));
        $this->assertArrayNotHasKey('sql', $content);

        [$otherItem, $mineItem] = $content['member'];
        $this->assertSame(
            ['Accueil', 'publish', false, 'none', 'article'],
            [
                $mineItem['title'],
                $mineItem['status'],
                $mineItem['disabled'],
                $mineItem['validationStatus'],
                $mineItem['category'],
            ],
        );
        $this->assertSame(['fr', 'en', 'es'], array_column($mineItem['translations'], 'locale'));
        $this->assertSame(
            ['Accueil en', 'accueil-en'],
            [$mineItem['translations'][1]['title'], $mineItem['translations'][1]['slug']],
        );
        $this->assertSame(
            [
                ['id' => $header->getId(), 'name' => 'Haut', 'position' => 'header'],
                ['id' => $footer->getId(), 'name' => 'Pied', 'position' => 'footer'],
            ],
            array_map(fn(array $menu) => array_diff_key($menu, ['@type' => 0]), $mineItem['menus']),
        );
        $this->assertTrue($mineItem['permissions']['edit']);
        $this->assertNull($mineItem['menuLock']);

        $this->assertSame(
            ['draft', 'pending', true, []],
            [$otherItem['status'], $otherItem['validationStatus'], $otherItem['disabled'], $otherItem['menus']],
        );
        $this->assertFalse($otherItem['permissions']['edit']);
        $this->assertSame('forbidden', $otherItem['menuLock']);

        $content = $this->decode($this->requestV2('GET', '/admin/pages?locale=en', headers: $headers));
        $this->assertSame('Brouillon en', $content['member'][0]['title']);
    }

    /**
     * Recherche sans tenir compte de la casse, repli sur le titre de la langue par défaut, tri et pagination
     * @return void
     */
    public function testFilters(): void
    {
        $headers = $this->contributorHeaders($user);
        $alpha = $this->createTitledPage($user, 'Alpha');
        $beta = $this->createTitledPage($user, 'beta');
        $gamma = $this->createPage($user, ['category' => PageCategory::PAGE->value]);
        $this->createPageTranslation($gamma, ['locale' => 'fr', 'titre' => 'Gamma', 'url' => 'gamma']);

        $this->assertSame([$beta->getId()], $this->ids('/admin/pages?search=BET', $headers));
        $this->assertSame([$gamma->getId()], $this->ids('/admin/pages?search=gam&locale=en', $headers));
        $this->assertSame(
            [$alpha->getId(), $beta->getId(), $gamma->getId()],
            $this->ids('/admin/pages?order[title]=asc&locale=en', $headers),
        );
        $this->assertSame([$beta->getId()], $this->ids('/admin/pages?itemsPerPage=1&page=2', $headers));
        $this->assertProblem($this->requestV2('GET', '/admin/pages?order[title]=haut', headers: $headers), 422);
    }

    /**
     * La requête SQL renvoyée au super administrateur s'exécute sur la base et rend les mêmes pages, dans le même
     * ordre, que la réponse
     * @return void
     */
    public function testSqlQuery(): void
    {
        $user = $this->createUserSuperAdmin(['disabled' => false, 'anonymous' => false]);
        $headers = $this->adminSessionHeaders($user);
        $this->createTitledPage($user, "L'été ? 100% \\ a_b");
        $this->createTitledPage($user, "l'été ? 100% \\ a_b bis");
        $this->createTitledPage(null, 'Autre');
        $connection = $this->container->get(Connection::class);

        foreach (
            [
                '/admin/pages?sql=true',
                '/admin/pages?sql=true&search=' . rawurlencode("L'ÉTÉ ? 100% \\ A_B") . '&order[title]=desc',
                '/admin/pages?sql=true&order[updatedAt]=asc&itemsPerPage=1&page=2',
                '/admin/pages?sql=true&locale=es&search=bis',
            ]
            as $path
        ) {
            $response = $this->requestV2('GET', $path, headers: $headers);
            $this->assertEquals(200, $response->getStatusCode(), $path);
            $content = $this->decode($response);
            $this->assertNotSame([], $content['member'], $path);
            $this->assertStringNotContainsString('password', $content['sql'], $path);
            $rows = $connection->executeQuery($content['sql'])->fetchAllAssociative();
            $this->assertSame(
                array_column($content['member'], 'id'),
                array_map(fn(array $row) => $this->firstId($row), $rows),
                $path . "\n" . $content['sql'],
            );
        }
    }

    /**
     * L'opération répond 404 quand elle ou le module Pages est désactivé
     * @return void
     */
    public function testDisabled(): void
    {
        $headers = $this->contributorHeaders();
        $activationService = $this->container->get(ModuleActivationService::class);

        $activationService->setOperationDisabled('admin_page_get_collection', true);
        $this->assertProblem($this->requestV2('GET', '/admin/pages', headers: $headers), 404);

        $activationService->setOperationDisabled('admin_page_get_collection', false);
        $this->assertEquals(200, $this->requestV2('GET', '/admin/pages', headers: $headers)->getStatusCode());

        $activationService->setModuleDisabled(CoreModuleId::PAGE->value, true);
        $this->assertProblem($this->requestV2('GET', '/admin/pages', headers: $headers), 404);
    }

    /**
     * Page traduite dans les trois langues : $title en français, « $title en » et « $title es » ailleurs
     * @param User|null $user
     * @param string $title
     * @param array $customData
     * @return Page
     */
    private function createTitledPage(?User $user, string $title, array $customData = []): Page
    {
        $page = $this->createPage(
            $user,
            array_merge(['category' => PageCategory::PAGE->value, 'disabled' => false], $customData),
        );
        $slug = strtolower((string) preg_replace('/[^a-z]+/i', '-', $title));
        foreach (['fr' => '', 'en' => ' en', 'es' => ' es'] as $locale => $suffix) {
            $this->createPageTranslation($page, [
                'locale' => $locale,
                'titre' => $title . $suffix,
                'url' => $slug . ($suffix === '' ? '' : '-' . $locale),
            ]);
        }
        return $page;
    }

    /**
     * En-têtes d'une session back-office d'un nouveau contributeur
     * @param User|null $user rempli avec le contributeur créé
     * @return array<string, string>
     */
    private function contributorHeaders(?User &$user = null): array
    {
        $user = $this->createUserContributeur(['disabled' => false, 'anonymous' => false]);
        return $this->adminSessionHeaders($user);
    }

    /**
     * Valeur de la première colonne id_* d'une ligne, celle de la page dans la requête générée par Doctrine
     * @param array<string, mixed> $row
     * @return int
     */
    private function firstId(array $row): int
    {
        foreach ($row as $column => $value) {
            if (str_starts_with($column, 'id_')) {
                return (int) $value;
            }
        }
        return 0;
    }

    /**
     * Identifiants des pages d'une collection
     * @param string $path
     * @param array $headers
     * @return int[]
     */
    private function ids(string $path, array $headers): array
    {
        $response = $this->requestV2('GET', $path, headers: $headers);
        $this->assertEquals(200, $response->getStatusCode(), $path);
        return array_column($this->decode($response)['member'], 'id');
    }
}
