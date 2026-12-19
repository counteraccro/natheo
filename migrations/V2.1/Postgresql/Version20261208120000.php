<?php

declare(strict_types=1);
/**
 * Migration v2.1 (PostgreSQL) : paramètres des notifications enregistrés sans entités HTML
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace DoctrineMigrations\V2_1\Postgresql;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Équivalent PostgreSQL de DoctrineMigrations\V2_1\Mysql\Version20261208120000
 */
final class Version20261208120000 extends AbstractMigration
{
    /**
     * Entité HTML et caractère qu'elle remplace dans le JSON des paramètres, « & » en dernier
     */
    private const array ENTITIES = [
        '&lt;' => '<',
        '&gt;' => '>',
        '&quot;' => '\\"',
        '&#039;' => "'",
        '&apos;' => "'",
        '&amp;' => '&',
    ];

    public function getDescription(): string
    {
        return 'Notifications : entités HTML des paramètres décodées (PostgreSQL)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof PostgreSQLPlatform), 'Migration réservée à PostgreSQL');

        foreach (self::ENTITIES as $entity => $character) {
            $this->replace($entity, $character);
        }
    }

    public function down(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof PostgreSQLPlatform), 'Migration réservée à PostgreSQL');

        $this->replace('&', '&amp;');
        foreach (['&lt;' => '<', '&gt;' => '>', '&quot;' => '\\"', '&#039;' => "'"] as $entity => $character) {
            $this->replace($character, $entity);
        }
    }

    /**
     * @param string $search
     * @param string $replace
     * @return void
     */
    private function replace(string $search, string $replace): void
    {
        $this->addSql('UPDATE notification SET parameters = REPLACE(parameters, ?, ?) WHERE parameters IS NOT NULL', [
            $search,
            $replace,
        ]);
    }
}
