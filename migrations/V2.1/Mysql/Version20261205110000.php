<?php

declare(strict_types=1);
/**
 * Migration v2.1 (MySQL / MariaDB) : brouillons des pages au format du contenu de l'API d'administration
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace DoctrineMigrations\V2_1\Mysql;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Équivalent MySQL / MariaDB de DoctrineMigrations\V2_1\Postgresql\Version20261205110000
 */
final class Version20261205110000 extends AbstractMigration
{
    /**
     * Slug de chaque valeur de PageCategory au moment de la migration
     * @var array<int, string>
     */
    private const array CATEGORIES = [
        1 => 'page',
        2 => 'article',
        3 => 'projet',
        4 => 'blog',
        5 => 'evenement',
        6 => 'news',
        7 => 'evolution',
        8 => 'documentation',
        9 => 'faq',
    ];

    /**
     * Slug de chaque valeur de PageRender au moment de la migration
     * @var array<int, string>
     */
    private const array RENDERS = [
        1 => 'one_block',
        2 => 'two_block',
        3 => 'three_block',
        4 => 'two_block_bottom',
        5 => 'three_block_bottom',
        6 => 'one_two_block',
        7 => 'two_one_block',
        8 => 'two_two_block',
    ];

    /**
     * Slug de chaque valeur de PageContentType au moment de la migration
     * @var array<int, string>
     */
    private const array TYPES = [1 => 'text', 2 => 'faq', 3 => 'listing'];

    /**
     * Slug de chaque valeur de CommentStatus au moment de la migration
     * @var array<int, string>
     */
    private const array RULES = [1 => 'wait_validation', 2 => 'validate', 3 => 'moderate'];

    /**
     * Noms des métas d'une page
     * @var string[]
     */
    private const array METAS = ['description', 'keywords', 'author', 'copyright'];

    public function getDescription(): string
    {
        return 'Pages : brouillons convertis au format du contenu de l\'API d\'administration (MySQL / MariaDB)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        foreach ($this->connection->fetchAllAssociative('SELECT id, data FROM page_draft') as $row) {
            $data = json_decode((string) $row['data'], true);
            if (!is_array($data) || isset($data['blocks'])) {
                continue;
            }
            $this->addSql('UPDATE page_draft SET data = ? WHERE id = ?', [
                json_encode(self::toContent($data), JSON_THROW_ON_ERROR),
                (int) $row['id'],
            ]);
        }
    }

    public function down(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        foreach ($this->connection->fetchAllAssociative('SELECT id, page_id, data FROM page_draft') as $row) {
            $data = json_decode((string) $row['data'], true);
            if (!is_array($data) || !isset($data['blocks'])) {
                continue;
            }
            $this->addSql('UPDATE page_draft SET data = ? WHERE id = ?', [
                json_encode(self::toEditorData($data, (int) $row['page_id']), JSON_THROW_ON_ERROR),
                (int) $row['id'],
            ]);
        }
    }

    /**
     * Brouillon de l'ancien éditeur converti au format du contenu de l'API. Les blocs perdent leur identifiant,
     * l'ancien éditeur les recréant à chaque enregistrement
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function toContent(array $data): array
    {
        $metas = [];
        foreach ($data['pageMetas'] ?? [] as $meta) {
            foreach ($meta['pageMetaTranslations'] ?? [] as $translation) {
                $metas[(string) ($translation['locale'] ?? '')][(string) ($meta['name'] ?? '')] =
                    (string) ($translation['value'] ?? '');
            }
        }

        $translations = [];
        foreach ($data['pageTranslations'] ?? [] as $translation) {
            $locale = (string) ($translation['locale'] ?? '');
            $values = [];
            foreach (self::METAS as $name) {
                $values[$name] = $metas[$locale][$name] ?? '';
            }
            $translations[] = [
                'locale' => $locale,
                'title' => (string) ($translation['titre'] ?? ''),
                'slug' => (string) ($translation['url'] ?? ''),
                'metas' => $values,
            ];
        }

        $blocks = [];
        foreach ($data['pageContents'] ?? [] as $content) {
            $type = self::TYPES[(int) ($content['type'] ?? 0)] ?? 'text';
            $texts = [];
            foreach ($type === 'text' ? $content['pageContentTranslations'] ?? [] : [] as $text) {
                $texts[] = ['locale' => (string) ($text['locale'] ?? ''), 'text' => (string) ($text['text'] ?? '')];
            }
            $typeId = isset($content['typeId']) && is_numeric($content['typeId']) ? (int) $content['typeId'] : null;
            $blocks[] = [
                'id' => null,
                'slot' => (int) ($content['renderBlock'] ?? 1),
                'type' => $type,
                'content' => [
                    'translations' => $texts,
                    'faq' => $type === 'faq' ? $typeId : null,
                    'category' => $type === 'listing' ? self::CATEGORIES[(int) $typeId] ?? null : null,
                ],
            ];
        }
        usort($blocks, fn(array $a, array $b) => $a['slot'] <=> $b['slot']);

        $tags = [];
        foreach ($data['tags'] ?? [] as $tag) {
            $id = is_array($tag) ? $tag['id'] ?? null : $tag;
            if (is_numeric($id)) {
                $tags[] = (int) $id;
            }
        }
        $menus = array_values(
            array_filter(
                array_map('intval', is_array($data['menus'] ?? null) ? $data['menus'] : []),
                fn(int $id) => $id > 0,
            ),
        );
        $header = $data['headerImg'] ?? null;

        return [
            'category' => self::CATEGORIES[(int) ($data['category'] ?? 0)] ?? 'page',
            'render' => self::RENDERS[(int) ($data['render'] ?? 0)] ?? 'one_block',
            'headerImage' => is_string($header) && $header !== '' ? $header : null,
            'comments' => [
                'open' => (bool) ($data['isOpenComment'] ?? ($data['openComment'] ?? false)),
                'rule' => self::RULES[(int) ($data['ruleComment'] ?? 0)] ?? 'wait_validation',
            ],
            'translations' => $translations,
            'blocks' => $blocks,
            'tags' => $tags,
            'menus' => $menus,
        ];
    }

    /**
     * Contenu au format de l'API reconverti au format de l'ancien éditeur
     * @param array<string, mixed> $content
     * @param int $pageId
     * @return array<string, mixed>
     */
    public static function toEditorData(array $content, int $pageId): array
    {
        $metas = [];
        $translations = [];
        foreach ($content['translations'] ?? [] as $translation) {
            $translations[] = [
                'locale' => $translation['locale'],
                'titre' => $translation['title'],
                'url' => $translation['slug'],
            ];
            foreach (self::METAS as $name) {
                $metas[$name][] = ['locale' => $translation['locale'], 'value' => $translation['metas'][$name] ?? ''];
            }
        }

        $contents = [];
        foreach ($content['blocks'] ?? [] as $block) {
            $type = (int) array_search($block['type'], self::TYPES, true);
            $typeId = match ($block['type']) {
                'faq' => $block['content']['faq'] ?? null,
                'listing' => array_search($block['content']['category'] ?? '', self::CATEGORIES, true) ?: null,
                default => null,
            };
            $contents[] = [
                'renderBlock' => $block['slot'],
                'renderOrder' => 1,
                'type' => $type,
                'typeId' => $typeId,
                'pageContentTranslations' => $block['type'] === 'text' ? $block['content']['translations'] : [],
            ];
        }

        return [
            'id' => $pageId,
            'render' => (int) array_search($content['render'] ?? '', self::RENDERS, true) ?: 1,
            'status' => 1,
            'category' => (int) array_search($content['category'] ?? '', self::CATEGORIES, true) ?: 1,
            'ruleComment' => (int) array_search($content['comments']['rule'] ?? '', self::RULES, true) ?: 1,
            'landingPage' => false,
            'isOpenComment' => (bool) ($content['comments']['open'] ?? true),
            'headerImg' => $content['headerImage'] ?? null,
            'pageTranslations' => $translations,
            'pageContents' => $contents,
            'pageMetas' => array_map(
                fn(string $name) => ['name' => $name, 'pageMetaTranslations' => $metas[$name] ?? []],
                self::METAS,
            ),
            'tags' => array_map(fn(int $id) => ['id' => $id], $content['tags'] ?? []),
            'menus' => $content['menus'] ?? [],
        ];
    }
}
