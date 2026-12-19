<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de GET /admin/pages
 */

namespace App\Tests\Api\V2\Admin\Content\Page;

use App\Api\V2\Resource\Admin\Content\Page\AdminPage;
use App\Enum\Admin\Comment\CommentStatus;
use App\Enum\Admin\Content\Menu\MenuPosition;
use App\Enum\Admin\Content\Menu\MenuType;
use App\Enum\Admin\Content\Page\PageCategory;
use App\Enum\Admin\Content\Page\PageStatistics;
use App\Enum\Admin\Content\Page\PageStatus;
use App\Enum\Admin\Content\Page\PageValidationStatus;
use App\Enum\Admin\Module\CoreModuleId;
use App\Service\Admin\Module\ModuleActivationService;
use Doctrine\DBAL\Connection;

class AdminPageGetCollectionTest extends AdminPageTestCase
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
     * Auteur, landing page, brouillon, tags triés par libellé dans la langue de contenu, commentaires et lectures
     * @return void
     */
    public function testSummaryFields(): void
    {
        $headers = $this->contributorHeaders($user);
        $page = $this->createTitledPage($user, 'Accueil', ['landingPage' => true]);
        $other = $this->createTitledPage(null, 'Autre');
        $this->createPageDraft($page);
        foreach (['Zèbre' => '#000000', 'Abeille' => '#ffffff'] as $label => $color) {
            $tag = $this->createTag(null, ['color' => $color, 'disabled' => false]);
            $this->createTagTranslation($tag, ['locale' => 'fr', 'label' => $label]);
            $this->createTagTranslation($tag, ['locale' => 'en', 'label' => 'en ' . $label]);
            $this->createPageTag($page, $tag);
        }
        foreach ([CommentStatus::VALIDATE, CommentStatus::WAIT_VALIDATION] as $status) {
            $this->createComment($page, customData: ['status' => $status->value]);
        }
        $this->createPageStatistique($page, ['key' => PageStatistics::NB_READ->value, 'value' => '42']);
        $this->createPageStatistique($page, ['key' => PageStatistics::NB_VISITEUR->value, 'value' => '7']);

        $content = $this->decode($this->requestV2('GET', '/admin/pages', headers: $headers));
        [$otherItem, $item] = $content['member'];
        $this->assertSame(
            [['id' => $user->getId(), 'login' => $user->getLogin()], true, true, 2, 42],
            [
                array_diff_key($item['author'], ['@type' => 0]),
                $item['landingPage'],
                $item['hasDraft'],
                $item['commentCount'],
                $item['readCount'],
            ],
        );
        $this->assertSame(['Abeille', 'Zèbre'], array_column($item['tags'], 'label'));
        $this->assertSame(['#ffffff', '#000000'], array_column($item['tags'], 'color'));
        $this->assertSame(
            [false, false, 0, 0, []],
            [
                $otherItem['landingPage'],
                $otherItem['hasDraft'],
                $otherItem['commentCount'],
                $otherItem['readCount'],
                $otherItem['tags'],
            ],
        );
        $this->assertSame($other->getUser()?->getId(), $otherItem['author']['id']);

        $content = $this->decode($this->requestV2('GET', '/admin/pages?locale=en', headers: $headers));
        $this->assertSame(['en Abeille', 'en Zèbre'], array_column($content['member'][1]['tags'], 'label'));
    }

    /**
     * Tris du tableau de bord : lectures comparées en nombre, date de création, date de soumission ; date de
     * création et état de la validation dans le résumé
     * @return void
     */
    public function testDashboardOrders(): void
    {
        $headers = $this->contributorHeaders($user);
        $nine = $this->createTitledPage($user, 'Neuf');
        $hundred = $this->createTitledPage($user, 'Cent', [
            'status' => PageStatus::DRAFT->value,
            'validationStatus' => PageValidationStatus::PENDING->value,
            'validationAt' => new \DateTimeImmutable('2026-02-02 10:00:00'),
            'validationUser' => $user,
        ]);
        $none = $this->createTitledPage(null, 'Aucune', [
            'status' => PageStatus::DRAFT->value,
            'validationStatus' => PageValidationStatus::PENDING->value,
            'validationAt' => new \DateTimeImmutable('2026-02-01 10:00:00'),
        ]);
        // La création de l'entité impose la date du jour
        foreach (['2026-01-03' => $nine, '2026-01-01' => $hundred, '2026-01-02' => $none] as $date => $page) {
            $this->persistAndFlush($page->setCreatedAt(new \DateTimeImmutable($date)));
        }
        $this->createPageStatistique($nine, ['key' => PageStatistics::NB_READ->value, 'value' => '9']);
        $this->createPageStatistique($hundred, ['key' => PageStatistics::NB_READ->value, 'value' => '100']);

        $this->assertSame(
            [$hundred->getId(), $nine->getId(), $none->getId()],
            $this->ids('/admin/pages?order[readCount]=desc', $headers),
        );
        $this->assertSame(
            [$nine->getId(), $none->getId(), $hundred->getId()],
            $this->ids('/admin/pages?order[createdAt]=desc', $headers),
        );
        $this->assertSame(
            [$none->getId(), $hundred->getId()],
            $this->ids('/admin/pages?validation=pending&order[validationAt]=asc', $headers),
        );

        $response = $this->requestV2('GET', '/admin/pages?order[createdAt]=asc', headers: $headers);
        $this->assertMatchesResourceCollectionJsonSchema(AdminPage::class);
        [$hundredItem, , $nineItem] = $this->decode($response)['member'];
        $this->assertSame(
            (new \DateTimeImmutable('2026-01-01'))->format(\DateTimeInterface::ATOM),
            $hundredItem['createdAt'],
        );
        $this->assertSame(
            [
                'pending',
                ['id' => $user->getId(), 'login' => $user->getLogin()],
                (new \DateTimeImmutable('2026-02-02 10:00:00'))->format(\DateTimeInterface::ATOM),
            ],
            [
                $hundredItem['validation']['status'],
                array_diff_key($hundredItem['validation']['user'], ['@type' => 0]),
                $hundredItem['validation']['at'],
            ],
        );
        $this->assertSame(
            ['none', null, null],
            array_values(array_intersect_key($nineItem['validation'], ['status' => 0, 'user' => 0, 'at' => 0])),
        );
    }

    /**
     * Statut de publication, validation, slug exact dans la langue de contenu, état et auteur
     * @return void
     */
    public function testPageFilters(): void
    {
        $headers = $this->contributorHeaders($user);
        $published = $this->createTitledPage($user, 'Publiee');
        $draft = $this->createTitledPage($user, 'Brouillon', [
            'status' => PageStatus::DRAFT->value,
            'validationStatus' => PageValidationStatus::PENDING->value,
        ]);
        $archived = $this->createTitledPage(null, 'Archivee', [
            'status' => PageStatus::ARCHIVED->value,
            'validationStatus' => PageValidationStatus::REFUSED->value,
            'disabled' => true,
        ]);

        $this->assertSame([$published->getId()], $this->ids('/admin/pages?pageStatus=publish', $headers));
        $this->assertSame([$archived->getId()], $this->ids('/admin/pages?pageStatus=archived', $headers));
        $this->assertSame([$draft->getId()], $this->ids('/admin/pages?validation=pending', $headers));
        $this->assertSame([$archived->getId()], $this->ids('/admin/pages?validation=refused', $headers));
        $this->assertSame([$draft->getId()], $this->ids('/admin/pages?slug=BROUILLON', $headers));
        $this->assertSame([$draft->getId()], $this->ids('/admin/pages?slug=brouillon-en&locale=en', $headers));
        $this->assertSame([], $this->ids('/admin/pages?slug=brouillon-en', $headers));
        $this->assertSame([$archived->getId()], $this->ids('/admin/pages?status=disabled', $headers));
        $this->assertSame([$draft->getId(), $published->getId()], $this->ids('/admin/pages?author=me', $headers));
        $this->assertSame(
            [$published->getId(), $draft->getId(), $archived->getId()],
            $this->ids('/admin/pages?order[status]=asc', $headers),
        );
        $this->assertProblem($this->requestV2('GET', '/admin/pages?pageStatus=online', headers: $headers), 422);
        $this->assertProblem($this->requestV2('GET', '/admin/pages?validation=ok', headers: $headers), 422);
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
                '/admin/pages?sql=true&pageStatus=publish&validation=none&status=enabled&author=me',
                '/admin/pages?sql=true&slug=L-T-A-B&locale=fr',
                '/admin/pages?sql=true&order[status]=desc',
                '/admin/pages?sql=true&order[readCount]=desc&order[validationAt]=asc',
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
}
