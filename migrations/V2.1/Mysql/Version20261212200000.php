<?php

declare(strict_types=1);
/**
 * Migration v2.1 (MySQL / MariaDB) : table des traductions modifiées depuis le back-office
 * @author Gourdon Aymeric
 * @version 1.0
 */

namespace DoctrineMigrations\V2_1\Mysql;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Équivalent PostgreSQL : DoctrineMigrations\V2_1\Postgresql\Version20261212200000
 */
final class Version20261212200000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Traductions : table translation_override (MySQL / MariaDB)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql(
            'CREATE TABLE translation_override (id INT AUTO_INCREMENT NOT NULL, domain VARCHAR(100) NOT NULL, ' .
                'locale VARCHAR(10) NOT NULL, translation_key VARCHAR(255) NOT NULL, value LONGTEXT NOT NULL, ' .
                'updated_at DATETIME NOT NULL, updated_by_id INT DEFAULT NULL, ' .
                'UNIQUE INDEX UNIQ_TRANSLATION_OVERRIDE_KEY (domain, locale, translation_key), ' .
                'INDEX IDX_D111992C896DBBDE (updated_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4',
        );
        $this->addSql(
            'ALTER TABLE translation_override ADD CONSTRAINT FK_D111992C896DBBDE FOREIGN KEY (updated_by_id) ' .
                'REFERENCES `user` (id) ON DELETE SET NULL',
        );
    }

    public function down(Schema $schema): void
    {
        $this->skipIf(!($this->platform instanceof AbstractMySQLPlatform), 'Migration réservée à MySQL / MariaDB');

        $this->addSql('ALTER TABLE translation_override DROP FOREIGN KEY FK_D111992C896DBBDE');
        $this->addSql('DROP TABLE translation_override');
    }
}
