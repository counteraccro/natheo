<?php

declare(strict_types=1);
/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Tests de la migration Version20261205110000 : brouillons des pages au format du contenu de l'API
 */

namespace App\Tests\Doctrine\Migrations;

use App\Entity\Admin\Content\Page\PageDraft;
use App\Tests\AppWebTestCase;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;
use Psr\Log\NullLogger;

class PageDraftConversionMigrationTest extends AppWebTestCase
{
    /**
     * Brouillon de l'ancien éditeur converti, puis rendu à l'ancien format par down()
     * @return void
     */
    public function testUpAndDown(): void
    {
        $page = $this->createPage();
        $draft = (new PageDraft())->setPage($page)->setData([
            'id' => $page->getId(),
            'render' => 6,
            'status' => 1,
            'category' => 4,
            'ruleComment' => 3,
            'landingPage' => false,
            'isOpenComment' => true,
            'headerImg' => '/assets/medias/entete.webp',
            'pageTranslations' => [['locale' => 'fr', 'titre' => 'Accueil', 'url' => 'accueil']],
            'pageContents' => [
                ['renderBlock' => 3, 'renderOrder' => 1, 'type' => 3, 'typeId' => 2],
                [
                    'renderBlock' => 1,
                    'renderOrder' => 1,
                    'type' => 1,
                    'typeId' => null,
                    'pageContentTranslations' => [['locale' => 'fr', 'text' => '# Bonjour']],
                ],
                ['renderBlock' => 2, 'renderOrder' => 1, 'type' => 2, 'typeId' => 7],
            ],
            'pageMetas' => [
                ['name' => 'description', 'pageMetaTranslations' => [['locale' => 'fr', 'value' => 'Le site']]],
            ],
            'tags' => [['id' => 5, 'color' => '#000000']],
            'menus' => ['3', '-1'],
        ]);
        $this->persistAndFlush($draft);
        $connection = $this->container->get(Connection::class);

        $this->runMigration($connection, 'up');
        $data = json_decode(
            (string) $connection->fetchOne('SELECT data FROM page_draft WHERE id = ?', [$draft->getId()]),
            true,
        );
        // MySQL réordonne les clés d'une colonne JSON
        $this->assertEquals(
            [
                'category' => 'blog',
                'render' => 'one_two_block',
                'headerImage' => '/assets/medias/entete.webp',
                'comments' => ['open' => true, 'rule' => 'moderate'],
                'translations' => [
                    [
                        'locale' => 'fr',
                        'title' => 'Accueil',
                        'slug' => 'accueil',
                        'metas' => ['description' => 'Le site', 'keywords' => '', 'author' => '', 'copyright' => ''],
                    ],
                ],
                'blocks' => [
                    [
                        'id' => null,
                        'slot' => 1,
                        'type' => 'text',
                        'content' => [
                            'translations' => [['locale' => 'fr', 'text' => '# Bonjour']],
                            'faq' => null,
                            'category' => null,
                        ],
                    ],
                    [
                        'id' => null,
                        'slot' => 2,
                        'type' => 'faq',
                        'content' => ['translations' => [], 'faq' => 7, 'category' => null],
                    ],
                    [
                        'id' => null,
                        'slot' => 3,
                        'type' => 'listing',
                        'content' => ['translations' => [], 'faq' => null, 'category' => 'article'],
                    ],
                ],
                'tags' => [5],
                'menus' => [3],
            ],
            $data,
        );

        $this->runMigration($connection, 'down');
        $data = json_decode(
            (string) $connection->fetchOne('SELECT data FROM page_draft WHERE id = ?', [$draft->getId()]),
            true,
        );
        $this->assertSame(
            [6, 4, 3, 'accueil'],
            [$data['render'], $data['category'], $data['ruleComment'], $data['pageTranslations'][0]['url']],
        );
        $this->assertSame(
            [[1, 1, null], [2, 2, 7], [3, 3, 2]],
            array_map(
                fn(array $content) => [$content['renderBlock'], $content['type'], $content['typeId']],
                $data['pageContents'],
            ),
        );
        $this->assertSame('Le site', $data['pageMetas'][0]['pageMetaTranslations'][0]['value']);
    }

    /**
     * Exécute up() ou down() de la migration de la plateforme courante
     * @param Connection $connection
     * @param string $direction
     * @return void
     */
    private function runMigration(Connection $connection, string $direction): void
    {
        $platform = $connection->getDatabasePlatform() instanceof AbstractMySQLPlatform ? 'Mysql' : 'Postgresql';
        require_once dirname(__DIR__, 3) . '/migrations/V2.1/' . $platform . '/Version20261205110000.php';
        $class = 'DoctrineMigrations\\V2_1\\' . $platform . '\\Version20261205110000';

        /** @var AbstractMigration $migration */
        $migration = new $class($connection, new NullLogger());
        $migration->{$direction}(new Schema());
        foreach ($migration->getSql() as $query) {
            $connection->executeStatement($query->getStatement(), $query->getParameters(), $query->getTypes());
        }
    }
}
